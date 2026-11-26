<?php

namespace Tests;

use App\Models\Setting;
use App\Services\WorkTime;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Cache statis (jam kerja, hari libur, pengaturan) tidak boleh terbawa antar-uji
        WorkTime::flush();
        Setting::flushCache();
    }
}
