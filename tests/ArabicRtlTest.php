<?php

namespace Tests;

use Illuminate\Translation\MessageSelector;
use NumberFormatter;
use PHPUnit\Framework\TestCase;

class ArabicRtlTest extends TestCase
{
    private const SCRIPT = __DIR__.'/../plugins/laravel-arabic/skills/laravel-arabic-rtl/scripts/missing-translations.php';

    public function test_arabic_plural_line_from_the_skill(): void
    {
        $line = 'لا توجد طلبات|طلب واحد|طلبان|:count طلبات|:count طلبًا|:count طلب';
        $selector = new MessageSelector;

        $expected = [0 => 'لا توجد طلبات', 1 => 'طلب واحد', 2 => 'طلبان', 7 => ':count طلبات', 10 => ':count طلبات', 25 => ':count طلبًا', 99 => ':count طلبًا', 100 => ':count طلب', 103 => ':count طلبات', 111 => ':count طلبًا'];

        foreach ($expected as $count => $text) {
            $this->assertSame($text, $selector->choose($line, $count, 'ar'), "count {$count}");
        }
    }

    public function test_digit_styles_described_in_the_skill(): void
    {
        $this->assertSame('١٢٣', (new NumberFormatter('ar-EG', NumberFormatter::DECIMAL))->format(123));
        $this->assertSame('١٢٣', (new NumberFormatter('ar-SA', NumberFormatter::DECIMAL))->format(123));
        $this->assertSame('123', (new NumberFormatter('ar@numbers=latn', NumberFormatter::DECIMAL))->format(123));
    }

    public function test_missing_translations_script(): void
    {
        $dir = sys_get_temp_dir().'/lang-'.uniqid();
        mkdir("{$dir}/en/admin", 0777, true);
        mkdir("{$dir}/ar/admin", 0777, true);

        file_put_contents("{$dir}/en/orders.php", "<?php return ['title' => 'Orders', 'status' => ['new' => 'New', 'shipped' => 'Shipped']];");
        file_put_contents("{$dir}/ar/orders.php", "<?php return ['title' => 'الطلبات', 'status' => ['new' => 'جديد']];");
        file_put_contents("{$dir}/en/admin/menu.php", "<?php return ['home' => 'Home'];");
        file_put_contents("{$dir}/en.json", json_encode(['Save' => 'Save', 'Cancel' => 'Cancel']));
        file_put_contents("{$dir}/ar.json", json_encode(['Save' => 'حفظ']));

        exec(sprintf('php %s %s %s 2>&1', escapeshellarg(self::SCRIPT), escapeshellarg("{$dir}/en"), escapeshellarg("{$dir}/ar")), $output, $exitCode);
        $text = implode("\n", $output);

        $this->assertSame(1, $exitCode, $text);
        $this->assertStringContainsString('3 missing', $text);
        $this->assertStringContainsString('orders.status.shipped', $text);
        $this->assertStringContainsString('admin/menu.home', $text);
        $this->assertStringContainsString('Cancel  (json)', $text);

        file_put_contents("{$dir}/ar/orders.php", "<?php return ['title' => 'الطلبات', 'status' => ['new' => 'جديد', 'shipped' => 'شُحن']];");
        file_put_contents("{$dir}/ar/admin/menu.php", "<?php return ['home' => 'الرئيسية'];");
        file_put_contents("{$dir}/ar.json", json_encode(['Save' => 'حفظ', 'Cancel' => 'إلغاء']));

        exec(sprintf('php %s %s %s 2>&1', escapeshellarg(self::SCRIPT), escapeshellarg("{$dir}/en"), escapeshellarg("{$dir}/ar")), $output2, $exitCode2);

        $this->assertSame(0, $exitCode2, implode("\n", $output2));
    }
}
