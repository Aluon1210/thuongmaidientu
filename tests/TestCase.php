<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    // Kiem thu xoa sach bang truoc khi chay: khong bao gio duoc tro vao co so du lieu dung chung.
    public function createApplication()
    {
        $app = parent::createApplication();
        $ten = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if ($ten !== ':memory:' && ! str_ends_with($ten, '_kiem_thu')) {
            throw new RuntimeException("Kiểm thử chỉ chạy trên :memory: hoặc cơ sở dữ liệu *_kiem_thu, không chạy trên {$ten}.");
        }

        return $app;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
