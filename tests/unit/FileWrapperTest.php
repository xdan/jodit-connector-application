<?php

use Jodit\components\File;
use Jodit\sources\FileSystem;

class FileWrapperTest extends \Codeception\Test\Unit {
	/**
	 * @var UnitTester
	 */
	protected $tester;
	protected File $file;

	protected function _before() {
		$this->file = File::create(
			realpath(__DIR__ . '/../files/folder1/алина test15510.jpg')
		);
	}

	protected function _after() {
	}

	// tests
	public function testGetName() {
		$this->assertEquals('алина test15510.jpg', $this->file->getName());
	}

	// tests
	public function testGetBaseName() {
		$this->assertEquals('алина test15510', $this->file->getBasename());
	}

	public function testGetExtension() {
		$this->assertEquals('jpg', $this->file->getExtension());
	}

	public function testGetPath() {
		$this->assertEquals(
			realpath(__DIR__ . '/../files/folder1/алина test15510.jpg'),
			$this->file->getPath()
		);
	}

	public function testSvgRemainsReadableButCannotBeUploaded(): void {
		$source = new FileSystem([], new \Jodit\components\Config([], null));
		$path = __DIR__ . '/../files/check.svg';
		$this->assertTrue(File::create($path)->isSafeFile($source));

		$this->expectExceptionCode(403);
		File::validateUpload($path, 'check.svg', $source);
	}
}
