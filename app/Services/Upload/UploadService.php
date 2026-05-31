<?php

namespace App\Services\Upload;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use App\Models\Upload;
use App\Models\UploadChunk;
use App\Enums\UploadStatus;
use App\Jobs\ProcessImageVariantsJob;
use Exception;

class UploadService
{
    /**
     * Chunk size (10 MB)
     */
    public const CHUNK_SIZE = 10485760;

    /**
     * Storage disk
     */
    private const DISK = 'local';

    /**
     * Temp upload directory
     */
    private const TEMP_DIRECTORY = 'private/uploads/temp';

    /**
     * Merged directory
     */
    private const MERGED_DIRECTORY = 'private/uploads/merged';

    /**
     * Init upload session.
     */
    public function init(
        array $data
    ): Upload {

        return DB::transaction(
            function () use (
                $data
            ) {

                return Upload::query()
                    ->create([
                        'upload_uuid' =>
                            (string) Str::uuid(),
                        'original_name' =>
                            $data['file_name'],
                        'file_name' =>
                            $this->generateFileName(
                                $data['file_name']
                            ),
                        'mime_type' =>
                            $data['mime_type'],
                        'size' =>
                            $data['file_size'],
                        'checksum' =>
                            strtolower(
                                $data['checksum']
                            ),
                        'total_chunks' =>
                            $data['total_chunks'],
                        'uploaded_chunks' => 0,
                        'status' =>
                            UploadStatus::PENDING,
                    ]);
            }
        );
    }

    /**
     * Upload chunk.
     *
     * Re-sending same chunk is overwrite-safe.
     */
    public function uploadChunk(
        array $data,
        UploadedFile $chunkFile
    ): UploadChunk {

        return DB::transaction(
            function () use (
                $data,
                $chunkFile
            ) {

                $upload =
                    Upload::query()
                        ->lockForUpdate()
                        ->byUuid(
                            $data['upload_uuid']
                        )
                        ->firstOrFail();

                /*
                |------------------------------------------------------------------
                | Block completed uploads
                |------------------------------------------------------------------
                */

                if (
                    $upload->isCompleted()
                ) {
                    throw new Exception(
                        'Upload already completed.'
                    );
                }

                $upload->markUploading();

                $chunkIndex =
                    (int) $data['chunk_index'];

                /*
                |------------------------------------------------------------------
                | Validate chunk checksum
                |------------------------------------------------------------------
                */

                $this->validateChunkChecksum(
                    chunkFile: $chunkFile,
                    expectedChecksum:
                        $data['checksum']
                );

                /*
                |------------------------------------------------------------------
                | Save chunk (overwrite-safe)
                |------------------------------------------------------------------
                */

                $chunkPath =
                    $this->getChunkPath(
                        uploadUuid:
                            $upload->upload_uuid,
                        chunkIndex:
                            $chunkIndex
                    );

                Storage::disk(
                    self::DISK
                )->putFileAs(
                    path:
                        dirname(
                            $chunkPath
                        ),

                    file:
                        $chunkFile,

                    name:
                        basename(
                            $chunkPath
                        )
                );

                /*
                |------------------------------------------------------------------
                | Persist chunk
                |------------------------------------------------------------------
                */

                $chunk =
                    UploadChunk::query()
                        ->updateOrCreate(

                            [
                                'upload_id' =>
                                    $upload->id,
                                'chunk_index' =>
                                    $chunkIndex,
                            ],

                            [
                                'checksum' =>
                                    strtolower(
                                        $data['checksum']
                                    ),
                                'path' =>
                                    $chunkPath,
                                'size' =>
                                    $chunkFile->getSize(),
                            ]
                        );

                /*
                |------------------------------------------------------------------
                | Progress tracking
                |------------------------------------------------------------------
                */

                $uploadedChunks =
                    $upload->chunks()
                        ->count();

                if (
                    $upload->uploaded_chunks
                    !==
                    $uploadedChunks
                ) {
                    $upload->update([

                        'uploaded_chunks' =>
                            $uploadedChunks,
                    ]);
                }

                return $chunk;
            }
        );
    }

    /**
     * Validate SHA-256 chunk checksum.
     */
    private function validateChunkChecksum(
        UploadedFile $chunkFile,
        string $expectedChecksum
    ): void {

        $actualChecksum =
            hash_file(
                'sha256',
                $chunkFile->getRealPath()
            );

        if (
            strtolower(
                $actualChecksum
            ) !==
            strtolower(
                $expectedChecksum
            )
        ) {
            throw new Exception(
                'Chunk checksum mismatch.'
            );
        }
    }

    /**
     * Temp chunk path.
     */
    private function getChunkPath(
        string $uploadUuid,
        int $chunkIndex
    ): string {

        return sprintf(
            '%s/%s/chunk_%s.part',
            self::TEMP_DIRECTORY,
            $uploadUuid,
            $chunkIndex
        );
    }

    /**
     * Merged file path.
     */
    private function getMergedPath(
        Upload $upload
    ): string {

        $extension =
            pathinfo(
                $upload->original_name,
                PATHINFO_EXTENSION
            );

        return sprintf(
            '%s/%s.%s',
            self::MERGED_DIRECTORY,
            $upload->upload_uuid,
            strtolower(
                $extension
            )
        );
    }

    /**
     * Generate unique file name.
     */
    private function generateFileName(
        string $fileName
    ): string {

        $extension =
            pathinfo(
                $fileName,
                PATHINFO_EXTENSION
            );

        return sprintf(
            '%s.%s',
            Str::uuid(),
            strtolower(
                $extension
            )
        );
    }

        /**
     * Resume upload.
     */
    public function resume(
        string $uuid
    ): array {

        $upload =
            Upload::query()
                ->byUuid($uuid)
                ->firstOrFail();

        return [

            'upload_uuid' =>
                $upload->upload_uuid,

            'status' =>
                $upload->status->value,

            'uploaded_chunks' =>
                $upload->getUploadedChunks(),

            'missing_chunks' =>
                $upload->getMissingChunks(),

            'progress' =>
                $upload->getProgressPercentage(),
        ];
    }

    /**
     * Complete upload.
     */
    public function complete(
        string $uploadUuid
    ): Upload {

        return DB::transaction(
            function () use (
                $uploadUuid
            ) {

                $upload =
                    Upload::query()
                        ->lockForUpdate()
                        ->byUuid(
                            $uploadUuid
                        )
                        ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | Idempotent completion
                |--------------------------------------------------------------------------
                */

                if (
                    $upload->isCompleted()
                ) {
                    return $upload;
                }

                /*
                |--------------------------------------------------------------------------
                | Validate upload completeness
                |--------------------------------------------------------------------------
                */

                if (
                    ! $upload->canFinalize()
                ) {
                    throw new Exception(
                        'Upload is incomplete.'
                    );
                }

                $this->validateAllChunksExist(
                    $upload
                );

                /*
                |--------------------------------------------------------------------------
                | Merge chunks
                |--------------------------------------------------------------------------
                */

                $mergedPath =
                    $this->mergeChunks(
                        $upload
                    );

                /*
                |--------------------------------------------------------------------------
                | Final checksum validation
                |--------------------------------------------------------------------------
                */

                $this->validateFinalChecksum(
                    upload: $upload,
                    mergedPath:
                        $mergedPath
                );

                /*
                |--------------------------------------------------------------------------
                | Mark completed
                |--------------------------------------------------------------------------
                */

                $upload->markCompleted(
                    $mergedPath
                );

                /*
                |--------------------------------------------------------------------------
                | Queue image processing
                |--------------------------------------------------------------------------
                */

                $jobClass = 'App\Jobs\ProcessImageVariantsJob';
                if (class_exists($jobClass)) {
                    $jobClass::dispatch($upload->id);
                }

                return $upload->fresh();
            }
        );
    }

    /**
     * Merge uploaded chunks.
     */
    private function mergeChunks(
        Upload $upload
    ): string {

        $mergedPath =
            $this->getMergedPath(
                $upload
            );

        $disk =
            Storage::disk(
                self::DISK
            );

        $directory =
            dirname(
                $mergedPath
            );

        if (
            ! $disk->exists(
                $directory
            )
        ) {
            $disk->makeDirectory(
                $directory
            );
        }

        $absoluteMergedPath =
            $disk->path(
                $mergedPath
            );

        $writeHandle =
            fopen(
                $absoluteMergedPath,
                'wb'
            );

        if (
            ! $writeHandle
        ) {
            throw new Exception(
                'Unable to create merged file.'
            );
        }

        try {

            $chunks =
                $upload->chunks()
                    ->ordered()
                    ->get();

            foreach (
                $chunks as $chunk
            ) {

                $absoluteChunkPath =
                    $disk->path(
                        $chunk->path
                    );

                if (
                    ! file_exists(
                        $absoluteChunkPath
                    )
                ) {

                    throw new Exception(
                        sprintf(
                            'Chunk [%s] missing.',
                            $chunk->chunk_index
                        )
                    );
                }

                $readHandle =
                    fopen(
                        $absoluteChunkPath,
                        'rb'
                    );

                while (
                    ! feof(
                        $readHandle
                    )
                ) {

                    fwrite(
                        $writeHandle,
                        fread(
                            $readHandle,
                            8192
                        )
                    );
                }

                fclose(
                    $readHandle
                );
            }

        } catch (
            \Throwable $exception
        ) {

            fclose(
                $writeHandle
            );

            $disk->delete(
                $mergedPath
            );

            throw $exception;
        }

        fclose(
            $writeHandle
        );

        return $mergedPath;
    }

    /**
     * Validate final upload checksum.
     */
    private function validateFinalChecksum(
        Upload $upload,
        string $mergedPath
    ): void {

        $absolutePath =
            Storage::disk(
                self::DISK
            )->path(
                $mergedPath
            );

        $checksum =
            hash_file(
                'sha256',
                $absolutePath
            );

        if (
            strtolower(
                $checksum
            ) !==
            strtolower(
                $upload->checksum
            )
        ) {

            Storage::disk(
                self::DISK
            )->delete(
                $mergedPath
            );

            $upload->markFailed();

            throw new Exception(
                'Checksum mismatch. Upload blocked.'
            );
        }
    }

    /**
     * Validate all chunks exist.
     */
    private function validateAllChunksExist(
        Upload $upload
    ): void {

        $missing =
            $upload->getMissingChunks();

        if (
            ! empty(
                $missing
            )
        ) {

            throw new Exception(
                sprintf(
                    'Missing chunks: %s',
                    implode(
                        ', ',
                        $missing
                    )
                )
            );
        }
    }

    /**
     * Cleanup temp chunks.
     */
    public function cleanupTempChunks(
        Upload $upload
    ): void {

        Storage::disk(
            self::DISK
        )->deleteDirectory(
            sprintf(
                '%s/%s',
                self::TEMP_DIRECTORY,
                $upload->upload_uuid
            )
        );
    }
}