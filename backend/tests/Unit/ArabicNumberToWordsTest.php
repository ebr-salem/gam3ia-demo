<?php

namespace Tests\Unit;

use App\Services\ArabicNumberToWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ArabicNumberToWordsTest extends TestCase
{
    #[DataProvider('contractProvider')]
    public function test_contract_amounts(mixed $amount, string $expected): void
    {
        $this->assertSame($expected, ArabicNumberToWords::convert($amount));
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function contractProvider(): array
    {
        return [
            '1' => [1, 'فقط جنيه مصري واحد لا غير'],
            '2' => [2, 'فقط جنيهان مصريان لا غير'],
            '5' => [5, 'فقط خمسة جنيهات مصرية لا غير'],
            '11' => [11, 'فقط أحد عشر جنيهاً مصرياً لا غير'],
            '100' => [100, 'فقط مائة جنيه مصري لا غير'],
            '1250' => [1250, 'فقط ألف ومائتان وخمسون جنيهاً مصرياً لا غير'],
            '3000' => [3000, 'فقط ثلاثة آلاف جنيه مصري لا غير'],
            '350.50' => [350.50, 'فقط ثلاثمائة وخمسون جنيهاً مصرياً وخمسون قرشاً لا غير'],
        ];
    }

    public function test_accepts_amounts_as_strings(): void
    {
        $this->assertSame(
            'فقط ألف ومائتان وخمسون جنيهاً مصرياً لا غير',
            ArabicNumberToWords::convert('1250'),
        );

        $this->assertSame(
            'فقط ثلاثمائة وخمسون جنيهاً مصرياً وخمسون قرشاً لا غير',
            ArabicNumberToWords::convert('350.50'),
        );
    }

    public function test_reads_tens_and_piasters(): void
    {
        $this->assertSame(
            'فقط واحد وعشرون جنيه مصري لا غير',
            ArabicNumberToWords::convert(21),
        );

        $this->assertSame(
            'فقط مائة جنيه مصري وخمسة وعشرون قروش لا غير',
            ArabicNumberToWords::convert(100.25),
        );
    }

    public function test_reads_thousands_and_millions(): void
    {
        $this->assertSame('فقط ألف جنيه مصري لا غير', ArabicNumberToWords::convert(1000));
        $this->assertSame('فقط ألفان جنيه مصري لا غير', ArabicNumberToWords::convert(2000));
        $this->assertSame('فقط اثنا عشر ألفاً جنيه مصري لا غير', ArabicNumberToWords::convert(12000));
        $this->assertSame('فقط مليون جنيه مصري لا غير', ArabicNumberToWords::convert(1000000));
        $this->assertSame('فقط عشرة ملايين جنيه مصري لا غير', ArabicNumberToWords::convert(10000000));
    }

    public function test_reads_zero(): void
    {
        $this->assertSame('فقط صفر جنيه مصري لا غير', ArabicNumberToWords::convert(0));
    }
}
