<?php

namespace Tests\Unit;

use App\Support\GoogleMapsUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GoogleMapsUrlTest extends TestCase
{
    #[DataProvider('urls')]
    public function test_exact_https_allowlist(?string $url, bool $expected): void
    {
        $this->assertSame($expected, GoogleMapsUrl::isAllowed($url));
    }

    public static function urls(): array
    {
        return [
            [null, false], ['', false], ['https://maps.google.com/?q=demo', true],
            ['https://www.google.com/maps', true], ['https://www.google.com/maps/place/demo', true],
            ['https://maps.app.goo.gl/demo', true], ['https://goo.gl/maps/demo', true],
            ['http://maps.google.com/', false], ['javascript:alert(1)', false], ['https://evilgoogle.com/maps', false],
            ['https://maps.google.com.evil.test/', false], ['https://www.google.com/maps.evil', false],
            ['https://www.google.com/search?q=maps', false], ['https://goo.gl/anything', false],
            ['https://user:secret@maps.google.com/', false], ['https://maps.google.com:8080/', false],
            ['https://maps.google.com\\@evil.test/', false], ['https://maps.google.com/ bad', false],
        ];
    }
}
