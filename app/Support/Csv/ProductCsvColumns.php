<?php

namespace App\Support\Csv;

class ProductCsvColumns
{
    public const REQUIRED = [
        'sku',
        'name',
        'price',
    ];

    public const OPTIONAL = [
        'description',
        'image_name',
    ];

    public const ALL = [
        'sku',
        'name',
        'description',
        'price',
        'image_name',
    ];
}