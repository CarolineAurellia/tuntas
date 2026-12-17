<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Foto yang diunggah selama tes (laporan, bukti, avatar, KTP relawan) disimpan di folder terpisah,
        // jadi pembersihan setelah tes tidak pernah menyentuh foto asli di storage/app/private.
        $root = base_path('storage/framework/testing/storage');
        File::ensureDirectoryExists($root.'/app/private');
        $this->app->useStoragePath($root);
    }
}
