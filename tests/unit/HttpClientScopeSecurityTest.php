<?php

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpClient\ScopingHttpClient;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

class HttpClientScopeSecurityTest extends TestCase {
	public function testDefaultScopeCredentialsStayWithinBaseHostAndPort(): void {
		$Requests = [];
		$Mock = new MockHttpClient(function ($Method, $Url, $Options) use (&$Requests) {
			$Requests[$Url] = $Options['headers'];
			return new MockResponse();
		});
		$Client = ScopingHttpClient::forBaseUri($Mock, 'https://api.example.com/base/', [
			'headers' => ['X-Test-Secret' => 'fake-token'],
		]);

		$Client->request('GET', '../outside')->getStatusCode();
		$Client->request('GET', '//other.example/steal')->getStatusCode();
		$Client->request('GET', '//api.example.com:8443/path')->getStatusCode();

		$this->assertContains('X-Test-Secret: fake-token', $Requests['https://api.example.com/outside']);
		$this->assertNotContains('X-Test-Secret: fake-token', $Requests['https://other.example/steal']);
		$this->assertNotContains('X-Test-Secret: fake-token', $Requests['https://api.example.com:8443/path']);
	}
}
