<?php
/** @var \Codeception\Scenario $scenario */

use Codeception\Util\HttpCode;

$I = new ApiTester($scenario);

$I->wantTo('Check uploading remote image from another site');

// A URL that resolves but has nothing behind it — the guard is opted out of
// here so the failure comes from the download itself
$I->sendGet('?action=fileUploadRemote&source=test&custom_config=%7B%22allowPrivateNetworkUploads%22%3Atrue%7D&url=' . urlencode('http://127.0.0.1:8082/no-such-file.png'));
$I->seeResponseCodeIs(HttpCode::OK); // 200
$I->seeResponseIsJson();

$I->seeResponseContainsJson([
    "success" => false,
    "data" => [
        "code" => 400
    ]
]);

$I->sendGet('?action=fileUploadRemote&source=test&url=' . urlencode('icon-joomla.png'));
$I->seeResponseCodeIs(HttpCode::OK); // 200
$I->seeResponseIsJson();

$I->seeResponseContainsJson([
    "success" => false,
    "data" => [
        "code" => 400
    ]
]);


// Without an explicit opt-in the SSRF guard must refuse a private address
$I->sendGet('?action=fileUploadRemote&source=test&url=' . urlencode('http://127.0.0.1:8082/artio.jpg'));
$I->seeResponseIsJson();

$I->seeResponseContainsJson([
    "success" => false,
    "data" => [
        "code" => 403
    ]
]);

$I->sendGet('?action=fileUploadRemote&source=test&custom_config=%7B%22allowPrivateNetworkUploads%22%3Atrue%7D&url=' . urlencode('http://127.0.0.1:8082/artio.jpg'));
$I->seeResponseCodeIs(HttpCode::OK); // 200
$I->seeResponseIsJson();

$I->seeResponseContainsJson([
    "success" => true,
    "data" => [
        "code" => 220
    ]
]);

$I->seeResponseJsonMatchesXpath('//data/newfilename');

$I->sendGet('?action=fileUploadRemote&source=test&custom_config=%7B%22allowPrivateNetworkUploads%22%3Atrue%7D&url=' . urlencode('http://127.0.0.1:8082/artio.jpg'));
$I->seeResponseContainsJson(['success' => false, 'data' => ['code' => 409]]);
$I->assertSame(
    hash_file('sha256', __DIR__ . '/../fixtures/artio.jpg'),
    hash_file('sha256', __DIR__ . '/../files/artio.jpg')
);

$I->sendGet('?action=fileRemove&source=test&name=artio.jpg');
$I->seeResponseIsJson();

$I->seeResponseContainsJson([
    "success" => true,
    "data" => [
        "code" => 220
    ]
]);

$I->sendGet('?action=fileUploadRemote&source=test&path=folder1&custom_config=%7B%22allowPrivateNetworkUploads%22%3Atrue%7D&url=' . urlencode('http://127.0.0.1:8082/artio.jpg'));
$I->seeResponseContainsJson(['success' => true, 'data' => [
    'baseurl' => 'http://localhost:8081/files/folder1/',
    'newfilename' => 'artio.jpg'
]]);
$I->assertFileExists(__DIR__ . '/../files/folder1/artio.jpg');
$I->sendGet('?action=fileRemove&source=test&path=folder1&name=artio.jpg');
$I->seeResponseContainsJson(['success' => true]);




