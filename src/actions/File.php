<?php
declare(strict_types=1);

namespace Jodit\actions;

use Jodit\components\Config;
use Jodit\components\File as UploadedFile;
use Jodit\components\Request;
use Jodit\Consts;
use Jodit\Helper;
use Exception;
use Jodit\interfaces\IFile;
use Jodit\interfaces\IResolveFile;
use Jodit\interfaces\ISource;

/**
 * Trait File
 * @package Jodit\actions
 */
trait File {
	public Request $request;
	public Config $config;

	/**
	 * Load remote image by URL to self host
	 * @throws Exception
	 */
	public function actionFileUploadRemote(): array {
		$url = $this->request->url;

		if (!$url) {
			throw new Exception(
				'The URL parameter is required',
				Consts::ERROR_CODE_BAD_REQUEST
			);
		}

		$result = parse_url($url);

		Helper::assertHttpScheme($result['scheme'] ?? '');

		if (!isset($result['host']) || !isset($result['path'])) {
			throw new Exception(
				'Invalid URL',
				Consts::ERROR_CODE_BAD_REQUEST
			);
		}

		$filename = Helper::makeSafe(basename($result['path']));

		if (!$filename) {
			throw new Exception(
				'Invalid URL',
				Consts::ERROR_CODE_BAD_REQUEST
			);
		}

		$source = $this->config->getCompatibleSource($this->request->source);
		$path = $source->getPath();
		if (!is_dir($path)) {
			throw new Exception('Upload destination must be a directory', Consts::ERROR_CODE_BAD_REQUEST);
		}
		$destination = $path . $filename;

		$this->config->checkSourcePermission(
			$source,
			$this->action,
			$path,
			pathinfo($filename, PATHINFO_EXTENSION)
		);

		if (!UploadedFile::canUpload($filename, $source)) {
			throw new Exception('Bad file', Consts::ERROR_CODE_FORBIDDEN);
		}

		if (file_exists($destination) || is_link($destination)) {
			throw new Exception('File already exists', Consts::ERROR_CODE_CONFLICT);
		}

		$temporary = tempnam(sys_get_temp_dir(), 'jodit-download-');
		if ($temporary === false) {
			throw new Exception('Unable to stage download', Consts::ERROR_CODE_IS_NOT_WRITEBLE);
		}

		try {
			Helper::downloadRemoteFile(
				$url,
				$temporary,
				!$this->config->allowPrivateNetworkUploads
			);
			UploadedFile::validateUpload($temporary, $filename, $source);
			Helper::publishNewFile($temporary, $destination);
		} finally {
			unlink($temporary);
		}

		$directory = substr($path, strlen($source->getRoot()));
		$urlPath = implode('/', array_map('rawurlencode', explode(Consts::DS, $directory)));

		return [
			'newfilename' => $filename,
			'baseurl' => rtrim($source->baseurl, '/') . '/' . $urlPath,
		];
	}

	/**
	 * Upload images
	 * @throws Exception
	 */
	public function actionFileUpload(): array {
		$source = $this->config->getCompatibleSource($this->request->source);

		$root = $source->getRoot();
		$path = $source->getPath();
		if (!is_dir($path)) {
			throw new Exception('Upload destination must be a directory', Consts::ERROR_CODE_BAD_REQUEST);
		}

		$this->config->access->checkPermission(
			$this->config->getUserRole(),
			$this->action,
			$path
		);

		$messages = [];

		$files = $this->uploadedFiles($source, $this->onExistsFromRequest());

		$isImages = [];

		$files = array_map(function ($file) use ($source, $root, &$isImages, &$messages) {
			$messages[] = 'File ' . $file->getName() . ' was uploaded';
			$isImages[] = $file->isImage();
			return str_replace($root, '', $file->getPath());
		}, $files);

		if (!count($files)) {
			throw new Exception(
				'No files have been uploaded',
				Consts::ERROR_CODE_NO_FILES_UPLOADED
			);
		}

		return [
			'baseurl' => $source->baseurl,
			'messages' => $messages,
			'files' => $files,
			'isImages' => $isImages,
		];
	}

	/**
	 * The `onExists` request parameter overrides `saveSameFileNameStrategy` for one upload
	 *
	 * @throws Exception
	 */
	private function onExistsFromRequest(): ?string {
		$onExists = $this->request->onExists;

		if ($onExists === null || $onExists === '') {
			return null;
		}

		if (!in_array($onExists, Helper::SAME_FILE_STRATEGIES, true)) {
			throw new Exception(
				'Unknown onExists value, expected one of ' .
					implode(', ', Helper::SAME_FILE_STRATEGIES),
				Consts::ERROR_CODE_BAD_REQUEST
			);
		}

		return $onExists;
	}

	/**
	 * Remove file
	 *
	 * @throws Exception
	 */
	public function actionFileRemove() : void {
		$this->config
			->getSource($this->request->source)
			->fileRemove($this->request->name);
	}

	/**
	 * @return IFile[]
	 */
	abstract protected function uploadedFiles(
		ISource $source,
		?string $onExists = null
	): array;

	/**
	 * Move file
	 * @throws Exception
	 */
	public function actionFileMove(): void {
		$this->config
			->getSource($this->request->source)
			->movePath($this->request->from);
	}

	/**
	 * Copy file
	 * @throws Exception
	 */
	public function actionFileCopy(): void {
		$this->config
			->getSource($this->request->source)
			->copyPath($this->request->from);
	}

	/**
	 * Rename file
	 * @throws Exception
	 */
	public function actionFileRename(): void {
		$this->config
			->getSource($this->request->source)
			->renamePath($this->request->name, $this->request->newname);
	}

	/**
	 * Get filepath by URL for local files
	 * @throws Exception
	 */
	public function actionGetLocalFileByUrl(): ?IResolveFile {
		$url = $this->request->url;

		if (!$url) {
			throw new Exception(
				'A full URL is required',
				Consts::ERROR_CODE_BAD_REQUEST
			);
		}

		$parts = parse_url($url);

		if (empty($parts['path'])) {
			throw new Exception('Empty URL', Consts::ERROR_CODE_BAD_REQUEST);
		}

		foreach ($this->config->getSources() as $source) {
			$result = $source->resolveFileByUrl($url);

			if ($result) {
				return $result;
			}
		}

		throw new Exception(
			'File does not exist or is above the root of the connector',
			Consts::ERROR_CODE_FAILED
		);
	}

	/**
	 * Send file by path, source and name
	 */
	public function actionFileDownload(): void {
		$this->config
			->getSource($this->request->source)
			->fileDownload($this->request->name);
	}
}
