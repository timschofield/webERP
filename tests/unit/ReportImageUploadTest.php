<?php

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

require_once(__DIR__ . '/../../reportwriter/includes/RCFunctions.php');

class ReportImageUploadTest extends TestCase
{
	public function testChecksExtensionAgainstActualImageFormat(): void
	{
		$images = __DIR__ . '/../../images/';
		$this->assertSame('png', ReportImageExtension('receipt.PNG', $images . 'logo_background.png'));
		$this->assertSame('jpg', ReportImageExtension('receipt.jpg', $images . 'default_logo.jpg'));
		$this->assertSame('jpeg', ReportImageExtension('receipt.JPEG', $images . 'default_logo.jpg'));
		$this->assertSame('gif', ReportImageExtension('receipt.gif', $images . 'flags/USD.gif'));
		$this->assertNull(ReportImageExtension('receipt.php', $images . 'logo_background.png'));
		$this->assertNull(ReportImageExtension('receipt.phtml', $images . 'logo_background.png'));
		$this->assertNull(ReportImageExtension('receipt.jpg', $images . 'logo_background.png'));
		$this->assertNull(ReportImageExtension('receipt.png', __FILE__));
	}

	public function testGeneratedNamesCannotRetainExecutableExtensionsOrPaths(): void
	{
		$filename = ReportImageFilename('../../receipt.php.PNG', 'png');
		$this->assertMatchesRegularExpression('/\Areceipt_php_[0-9a-f]{32}\.png\z/', $filename);
		$this->assertNotSame($filename, ReportImageFilename('../../receipt.php.PNG', 'png'));
		$this->assertMatchesRegularExpression('/\Aimage_[0-9a-f]{32}\.gif\z/', ReportImageFilename('....gif', 'gif'));
	}

	#[RunInSeparateProcess]
	public function testStoredGifIsListedAndFilenamesAreHtmlEscaped(): void
	{
		$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'weberp-images-' . bin2hex(random_bytes(8));
		mkdir($directory);
		$gif = $directory . DIRECTORY_SEPARATOR . 'logo&name.gif';
		$png = $directory . DIRECTORY_SEPARATOR . 'logo.png';
		try {
			copy(__DIR__ . '/../../images/flags/USD.gif', $gif);
			copy(__DIR__ . '/../../images/logo_background.png', $png);
			define('DefRptPath', $directory . DIRECTORY_SEPARATOR);
			$options = ReadImages('logo&name.gif');
			$this->assertStringContainsString('value="logo&amp;name.gif" selected', $options);
			$this->assertStringContainsString('value="logo.png"', $options);
		} finally {
			if (is_file($gif)) {
				unlink($gif);
			}
			if (is_file($png)) {
				unlink($png);
			}
			rmdir($directory);
		}
	}
}
