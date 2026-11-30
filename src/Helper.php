<?php
declare(strict_types=1);
/**
 * @package    jodit
 *
 * @author     Valeriy Chupurnov <chupurnov@gmail.com>
 * @license    GNU General Public License version 2 or later; see LICENSE
 * @link       https://xdsoft.net/jodit/
 */

namespace Jodit;

use Cocur\Slugify\Slugify;
use Exception;
use InvalidArgumentException;

/**
 * Class Helper
 * @package Jodit
 */
abstract class Helper {
	public static array $uploadErrors = [
		0 => 'There is no error, the file was uploaded successfully',
		1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
		2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
		3 => 'The uploaded file was only partially uploaded',
		4 => 'No file was uploaded',
		6 => 'Missing a temporary folder',
		7 => 'Failed to write file to disk.',
		8 => 'A PHP extension stopped the file upload.',
	];

	/**
	 * Convert number bytes to human format
	 *
	 */
	public static function humanFileSize(
		int $bytes,
		int $decimals = 2
	): string {
		$size = ['B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
		$factor = (int) floor((strlen((string) $bytes) - 1) / 3);

		return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) .
			$size[$factor];
	}

	/**
	 * Converts from human readable file size (kb,mb,gb,tb) to bytes
	 *
	 * @param string|int $from human readable file size. Example 1gb or 11.2mb
	 * @return int
	 */
	public static function convertToBytes($from) {
		if (is_numeric($from)) {
			return (int) $from;
		}

		if (!is_string($from)) {
			return 0;
		}

		// Accept a number with an optional unit: K/KB, M/MB, G/GB, T/TB
		// (case-insensitive, optional space, optional trailing "B"). This
		// must handle single-letter units like "15M" — PHP ini values use
		// them — not only two-letter "15MB"; otherwise "15M" was parsed as
		// 15 bytes and every upload failed with "size exceeds the allowable".
		if (!preg_match('/^\s*([0-9]+(?:\.[0-9]+)?)\s*([KMGT])B?\s*$/i', $from, $matches)) {
			return (int) $from;
		}

		$number = (float) $matches[1];
		$power = ['K' => 1, 'M' => 2, 'G' => 3, 'T' => 4][strtoupper($matches[2])];

		return (int) ($number * pow(1024, $power));
	}

	public static function translate(string $str): string {
		$replace = [
			'а' => 'a',
			'б' => 'b',
			'в' => 'v',
			'г' => 'g',
			'д' => 'd',
			'е' => 'e',
			'ё' => 'yo',
			'ж' => 'zh',
			'з' => 'z',
			'и' => 'i',
			'й' => 'y',
			'к' => 'k',
			'л' => 'l',
			'м' => 'm',
			'н' => 'n',
			'о' => 'o',
			'п' => 'p',
			'р' => 'r',
			'с' => 's',
			'т' => 't',
			'у' => 'u',
			'ф' => 'f',
			'х' => 'h',
			'ц' => 'ts',
			'ч' => 'ch',
			'ш' => 'sh',
			'щ' => 'shch',
			'ъ' => '',
			'ы' => 'i',
			'ь' => '',
			'э' => 'e',
			'ю' => 'yu',
			'я' => 'ya',
			' ' => '-',
			'А' => 'A',
			'Б' => 'B',
			'В' => 'V',
			'Г' => 'G',
			'Д' => 'D',
			'Е' => 'E',
			'Ё' => 'Yo',
			'Ж' => 'Zh',
			'З' => 'Z',
			'И' => 'I',
			'Й' => 'Y',
			'К' => 'K',
			'Л' => 'L',
			'М' => 'M',
			'Н' => 'N',
			'О' => 'O',
			'П' => 'P',
			'Р' => 'R',
			'С' => 'S',
			'Т' => 'T',
			'У' => 'U',
			'Ф' => 'F',
			'Х' => 'H',
			'Ц' => 'Ts',
			'Ч' => 'CH',
			'Ш' => 'Sh',
			'Щ' => 'Shch',
			'Ъ' => '',
			'Ы' => 'I',
			'Ь' => '',
			'Э' => 'E',
			'Ю' => 'Yu',
			'Я' => 'Ya',
		];

		$str = strtr($str, $replace);

		return $str;
	}

	public static function makeSafe(string $file): string {
		$file = rtrim(self::translate($file), '.');
		$regex = ['#(\.){2,}#', '#[^A-Za-z0-9\.\_\- ]#', '#^\.#'];
		return trim(preg_replace($regex, '', $file));
	}

	private static ?Slugify $slugify = null;
	public static function slugify(string $name): string {
		if (!self::$slugify) {
			self::$slugify = new Slugify();
		}
		return self::$slugify->slugify($name);
	}

	public static function assertPublicHttpUrl(string $url): void {
		self::resolvePublicHttpUrl($url);
	}

	public static function assertHttpScheme(string $scheme): void {
		if (!in_array(strtolower($scheme), ['http', 'https'], true)) {
			throw new Exception('Only http and https URLs are allowed', Consts::ERROR_CODE_BAD_REQUEST);
		}
	}

	/** @return string[] */
	private static function resolvePublicHttpUrl(string $url): array {
		$parts = parse_url($url);
		self::assertHttpScheme($parts['scheme'] ?? '');

		$host = strtolower(trim($parts['host'] ?? '', '[]'));

		if (
			$host === '' ||
			$host === 'localhost' ||
			str_ends_with($host, '.localhost') ||
			str_ends_with($host, '.local')
		) {
			throw new Exception(
				'Requests to this host are not allowed',
				Consts::ERROR_CODE_FORBIDDEN
			);
		}

		$ips = [];

		if (filter_var($host, FILTER_VALIDATE_IP)) {
			$ips[] = $host;
		} else {
			$records = @dns_get_record($host, DNS_A + DNS_AAAA);

			if (is_array($records)) {
				foreach ($records as $record) {
					if (!empty($record['ip'])) {
						$ips[] = $record['ip'];
					}
					if (!empty($record['ipv6'])) {
						$ips[] = $record['ipv6'];
					}
				}
			}

			if (!$ips) {
				$resolved = gethostbyname($host);
				if ($resolved && $resolved !== $host) {
					$ips[] = $resolved;
				}
			}
		}

		if (!$ips) {
			throw new Exception(
				'Could not resolve URL host',
				Consts::ERROR_CODE_BAD_REQUEST
			);
		}

		foreach ($ips as $ip) {
			if (self::isPrivateIp($ip)) {
				throw new Exception(
					'Requests to private or local addresses are not allowed',
					Consts::ERROR_CODE_FORBIDDEN
				);
			}
		}

		return $ips;
	}

	private static function isPrivateIp(string $ip): bool {
		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			return true;
		}

		$packed = inet_pton($ip);
		if ($packed === false) {
			return true;
		}

		if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
			$mapped = inet_ntop(substr($packed, 12));
			return $mapped === false || self::isPrivateIp($mapped);
		}

		$first = ord($packed[0]);
		if (strlen($packed) === 16 ? ($first & 0xe0) !== 0x20 : $first >= 224) {
			return true;
		}

		$flags = defined('FILTER_FLAG_GLOBAL_RANGE')
			? constant('FILTER_FLAG_GLOBAL_RANGE')
			: FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
		return !filter_var($ip, FILTER_VALIDATE_IP, $flags);
	}

	private static function fetchHttp(
		string $url,
		bool $restrictToPublic,
		int $maxRedirects = 5
	): string {
		$current = $url;

		for ($hop = 0; ; $hop++) {
			$parts = parse_url($current);
			$scheme = strtolower($parts['scheme'] ?? '');
			self::assertHttpScheme($scheme);
			$ips = $restrictToPublic ? self::resolvePublicHttpUrl($current) : [];

			$ch = curl_init($current);
			if ($ch === false || !curl_setopt_array($ch, [
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_CONNECTTIMEOUT => 30,
				CURLOPT_TIMEOUT => 60,
			])) {
				throw new Exception('Unable to initialize download', Consts::ERROR_CODE_BAD_REQUEST);
			}

			if ($restrictToPublic) {
				$port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
				$ip = $ips[0];
				$address = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
				if (!curl_setopt_array($ch, [
					CURLOPT_PROXY => '',
					CURLOPT_CONNECT_TO => ['::' . $address . ':' . $port],
				])) {
					throw new Exception('Unable to secure download connection', Consts::ERROR_CODE_BAD_REQUEST);
				}
			}

			$body = curl_exec($ch);
			$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$redirectUrl = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
			curl_close($ch);

			if ($status >= 300 && $status < 400 && $redirectUrl !== '') {
				if ($hop >= $maxRedirects) {
					throw new Exception(
						'Too many redirects',
						Consts::ERROR_CODE_BAD_REQUEST
					);
				}

				$current = $redirectUrl;
				continue;
			}

			if ($body === false || $status < 200 || $status >= 300) {
				throw new Exception(
					'File was not loaded',
					Consts::ERROR_CODE_BAD_REQUEST
				);
			}

			return (string) $body;
		}
	}

	public static function downloadRemoteFile(
		string $url,
		string $destinationFilename,
		bool $restrictToPublic = false
	): void {
		$raw = self::fetchHttp($url, $restrictToPublic);
		if ($raw === '') {
			throw new Exception('File was not loaded', Consts::ERROR_CODE_BAD_REQUEST);
		}
		if (file_put_contents($destinationFilename, $raw) !== strlen($raw)) {
			throw new Exception('Unable to stage download', Consts::ERROR_CODE_IS_NOT_WRITEBLE);
		}
	}

	public static function publishNewFile(string $validatedFile, string $destination): void {
		$directory = dirname($destination);
		$staged = tempnam($directory, '.jodit-upload-');
		if ($staged === false) {
			throw new Exception('Unable to stage download', Consts::ERROR_CODE_IS_NOT_WRITEBLE);
		}

		try {
			if (dirname($staged) !== realpath($directory) ||
				!copy($validatedFile, $staged) ||
				!chmod($staged, 0666 & ~umask())) {
				throw new Exception('Unable to stage download', Consts::ERROR_CODE_IS_NOT_WRITEBLE);
			}

			try {
				$published = @link($staged, $destination);
			} catch (Exception $e) {
				$published = false;
			}

			if (!$published) {
				clearstatcache(true, $destination);
				if (file_exists($destination) || is_link($destination)) {
					throw new Exception('File already exists', Consts::ERROR_CODE_CONFLICT);
				}
				throw new Exception('Unable to publish download', Consts::ERROR_CODE_IS_NOT_WRITEBLE);
			}
		} finally {
			unlink($staged);
		}
	}

	/**
	 * Names of the given PHP extensions that are not loaded in the current
	 * runtime
	 *
	 * @param string[] $extensions
	 * @return string[]
	 */
	public static function missingExtensions(array $extensions): array {
		return array_values(
			array_filter(
				$extensions,
				fn(string $extension) => !extension_loaded($extension)
			)
		);
	}

	public static function upperize(string $string): string {
		$string = preg_replace('#([a-z])([A-Z])#', '\1_\2', $string);
		return strtoupper($string);
	}

	public static function camelCase(string $string): string {
		$string = preg_replace_callback(
			'#([_])(\w)#',
			function ($m) {
				return strtoupper($m[2]);
			},
			strtolower($string)
		);

		return ucfirst($string);
	}

	public static function removeDirectory(string $dirPath): bool {
		if (!is_dir($dirPath)) {
			throw new InvalidArgumentException("$dirPath must be a directory");
		}

		if (substr($dirPath, strlen($dirPath) - 1, 1) != Consts::DS) {
			$dirPath .= Consts::DS;
		}

		$files = glob($dirPath . '*', GLOB_MARK);

		foreach ($files as $file) {
			if (is_dir($file)) {
				self::removeDirectory($file);
			} else {
				unlink($file);
			}
		}

		return rmdir($dirPath);
	}

	public static function copy(string $source, string $dest): bool {
		if (!file_exists($source)) {
			throw new InvalidArgumentException(
				"$source must be file or directory"
			);
		}

		if (is_file($source)) {
			return copy($source, $dest);
		}

		if (!is_dir($dest)) {
			mkdir($dest, fileperms($source));
		}

		$dir_handle = opendir($source);
		$ds = Consts::DS;

		while ($file = readdir($dir_handle)) {
			if ($file != '.' && $file != '..') {
				if (is_dir($source . $ds . $file)) {
					if (!is_dir($dest . $ds . $file)) {
						mkdir(
							$dest . $ds . $file,
							fileperms($source . $ds . $file)
						);
					}
				}

				self::copy($source . $ds . $file, $dest . $ds . $file);
			}
		}

		closedir($dir_handle);

		return true;
	}

	public static function normalizePath(string $path): string {
		return preg_replace('#[\\\\/]+#', '/', $path);
	}

	/**
	 * Return first of keys
	 * @return int|string|null
	 */
	public static function arrayKeyFirst(array $array) {
		if (count($array)) {
			reset($array);
			return key($array);
		}

		return null;
	}

	const SAME_FILE_STRATEGIES = ['addNumber', 'replace', 'error'];

	public static function sameFileStrategy(
		components\File $file,
		string $saveSameFileNameStrategy
	): string {
		switch ($saveSameFileNameStrategy) {
			case 'error':
				throw new Exception(
					'File already exists',
					Consts::ERROR_CODE_CONFLICT
				);

			case 'replace':
				return $file->getName();

			case 'addNumber':
			default:
				$i = 1;
				do {
					$newFileName =
						$file->getBasename() . "$i." . $file->getExtension();
					$i += 1;
				} while (file_exists($file->getFolder() . $newFileName));

				return $newFileName;
		}
	}
}
