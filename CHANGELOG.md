# Changelog

> **Tags:**
>
> - :boom: [Breaking Change]
> - :rocket: [New Feature]
> - :bug: [Bug Fix]
> - :memo: [Documentation]
> - :house: [Internal]
> - :nail_care: [Polish]

## 3.0.62

- Harden source permissions and file upload handling. Remote imports preserve existing files and use the requested destination, while SVG and SVGZ uploads are rejected.

## 3.0.61

#### :rocket: New Feature

- `fileUpload` accepts `onExists=addNumber|replace|error`, which overrides `saveSameFileNameStrategy` for that one upload; `replace` additionally needs the `FILE_REMOVE` permission on the path, since it destroys the existing file. The `error` strategy now answers with code `409` instead of the generic `400`, so a client can tell "the name is taken" from "could not save" and ask the user what to do. Requested by Kevin Sormann (li-life web+it) for an Overwrite / Rename / Cancel dialog in Finder.

## 3.0.60

#### :bug: Bug Fix

- A runtime without **mbstring** died with `Call to undefined function mb_strtolower()` from inside `File::getExtension()`, which reads as a connector bug rather than a missing PHP extension — a common surprise after a PHP upgrade, since the new build ships its own `php.ini` with the extension lines commented out. The connector now verifies `mbstring`, `gd`, `json` and `curl` before running an action and answers with a normal JSON error naming what is missing and which `php.ini` is loaded. Reported by Kevin Sormann (li-life web+it).

#### :house: Internal

- `config.platform-check` is enabled, so Composer's own autoload guard checks the required extensions and not just the PHP version — its default (`php-only`) is why the declared `ext-mbstring` requirement never fired at runtime.
- The test suite no longer downloads images from xdsoft.net: `tests/run.sh` serves `tests/fixtures` over a second local port. This removes the random 30-second timeouts (and revealed that one of the fetched URLs had been 404 for a while), gives the SSRF guard its first test, and takes the suite from ~13s to ~0.7s.

## 3.0.59

#### :rocket: New Feature

- New `fileCopy` / `folderCopy` actions: copy a file or a folder (recursively)
  to another directory. A name clash is resolved with a ` (N)` suffix, so
  copying into the same folder duplicates the item; copying a folder into
  itself or its own subtree is rejected. Gated by the new `FILE_COPY` /
  `FOLDER_COPY` access-control rules (allowed by default) and reported to the
  client as `allowFileCopy` / `allowFolderCopy` in the `permissions` answer.
  Powers Cut/Copy/Paste in the Jodit PRO Finder.

## 3.0.54

#### :lock: Security

- `fileUploadRemote` no longer follows redirects blindly: redirects are resolved
  manually and **each hop is re-validated** against the SSRF guard, so a public
  URL that 302-redirects to an internal address (e.g. `169.254.169.254`) is
  blocked too.

## 3.0.53

#### :lock: Security

- SSRF protection for `fileUploadRemote`: the `url` must be `http`/`https`, and
  its host must not resolve to a loopback / private / link-local / reserved
  address (`127.0.0.0/8`, `10/8`, `172.16/12`, `192.168/16`, `169.254/16`, `::1`,
  `fc00::/7`, `localhost`, …). Hostnames are resolved so a name pointing at an
  internal IP is caught too. Set `allowPrivateNetworkUploads => true` in the
  config to permit private hosts on a trusted internal setup.

## 3.0.52

#### :lock: Security

- `imageSave` and `imageLoad` now require a **POST** request; a `GET` is rejected
  with `406`. This prevents the read-only `imageLoad` from being embedded (via a
  cached/logged `GET`) and abused as an open file proxy.

## 3.0.51

#### :rocket: New Feature

- Add `imageLoad` action. It returns an image file as a base64 **data URL**
  through the CORS-enabled JSON API, so a browser on a different origin (a dev
  server, the image editor) can read a file the raw file host would otherwise
  block via CORS.

  Request:
  - `action=imageLoad`
  - `source` — source name
  - `path` — optional directory within the source
  - `name` — image file name

  Response:

  ```json
  {
  	"success": true,
  	"data": {
  		"code": 220,
  		"content": "data:image/jpeg;base64,…",
  		"name": "photo.jpg"
  	}
  }
  ```

## 3.0.50

#### :rocket: New Feature

- Add `imageSave` action. It receives a client-side edited image (crop, filters,
  finetune and annotations already baked into the bytes) as an uploaded
  multipart file and writes it, then returns the new public URL — mirroring the
  `imageResize`/`imageCrop` response. Used by the client-side image editor.

  Request (multipart/form-data):
  - `action=imageSave`
  - `source` — source name
  - `path` — optional directory within the source
  - `name` — original file name; overwritten in place when `newname` is omitted
  - `newname` — optional target file name ("save as")
  - `files` — the edited image bytes (multipart file field)

  Response:

  ```json
  {
  	"success": true,
  	"data": {
  		"code": 220,
  		"newPath": "http://localhost:8081/files/photo-edited.png"
  	}
  }
  ```

#### :bug: Bug Fix

- PHP 8.5 compatibility: the global error handler no longer escalates
  deprecation notices (`E_DEPRECATED` / `E_USER_DEPRECATED`) to a fatal `501`.
  Newer PHP deprecates functions still used by vendored libraries (e.g.
  SimpleImage's `imagedestroy()`), which previously broke image operations.

## 3.0.42

#### :boom: Breaking Change

- PHP 8

#### :internal: Internal

- Update dependencies

```
"abeautifulsite/simpleimage": "4.2.1"
"dompdf/dompdf": "3.0.0"
"cocur/slugify": "4.6.0"
```

### :rocket: New Feature

- Add `pdf` options to `config.php`

```php
"pdf" => [
	"defaultFont" => "serif",
	"isRemoteEnabled" => true,
	"paper" => [
		'format' => 'A4',
		'page_orientation' => 'portrait'
	]
]
```

## 3.0.1

#### :boom: Breaking Change

Change response for folders

There was:

```json
{
	"success": true,
	"data": {
		"sources": {
			"source1": {
				"folders": []
			},
			"source2": {
				"folders": []
			}
		}
	}
}
```

Now:

```json
{
	"success": true,
	"data": {
		"sources": [
			{
				"name": "source1",
				"folders": []
			},
			{
				"name": "source2",
				"folders": []
			}
		]
	}
}
```
