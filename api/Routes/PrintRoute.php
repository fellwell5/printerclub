<?php
use Slim\Routing\RouteCollectorProxy;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpInternalServerErrorException;

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;

use SVG\SVG;
use SVG\Nodes\Shapes\SVGRect;

$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);

$app->group('/print', function (RouteCollectorProxy $group) {

    $group->post('/{id:[0-9]+}/text', function ($request, $response, array $args) {
        global $t;
        
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);

        $params = (array) $request->getParsedBody();
        if (empty($params["text"])) {
            throw new HttpBadRequestException($request, "Required POST field text is empty or not set.");
        }
        $from_name = (!empty($params["from"])) ? (string) $params["from"] : "printerclub";
        $description = (!empty($params["description"])) ? (string) $params["description"] : null;

        $printer = $request->getAttribute("printer");

        $printed = PrinterConnection::to($printer["printer_uri"])->printText($printer["printer_uri"], $params["text"], $from_name);

        if ($printed) {
            PrintLog::add($user_id, $printer_id, 'api_print_text', $from_name, $description, $request->getAttribute("link"));
        }

        $output = ["printer_id" => $printer_id, "text" => $params["text"], "printed" => $printed];

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
    })->setName('print-text');

    $group->post('/{id:[0-9]+}/html', function ($request, $response, array $args) {
        global $t;
        
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);

        $params = (array) $request->getParsedBody();
        if (empty($params["html"])) {
            throw new HttpBadRequestException($request, "Required POST field html is empty or not set.");
        }
        $from_name = (!empty($params["from"])) ? (string) $params["from"] : "printerclub";
        $description = (!empty($params["description"])) ? (string) $params["description"] : null;

        $printer = $request->getAttribute("printer");
        if (PrinterConnection::isDirect($printer["printer_uri"])) {
            throw new HttpBadRequestException($request, tr("HTML geht nur bei Druckern über device.li. Schick stattdessen Text oder ein Bild."));
        }

        $printed = PrinterConnection::to($printer["printer_uri"])->printHtml($printer["printer_uri"], $params["html"], $from_name);

        if ($printed) {
            PrintLog::add($user_id, $printer_id, 'api_print_html', $from_name, $description, $request->getAttribute("link"));
        }

        $output = ["printer_id" => $printer_id, "html" => $params["html"], "printed" => $printed];

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
    })->setName('print-html');

    $group->post('/{id:[0-9]+}/image', function ($request, $response, array $args) {
        global $t;
        
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);

        $uploadedFiles = $request->getUploadedFiles();
        //var_dump($uploadedFiles);
        if (!isset($uploadedFiles['image'])) {
            throw new HttpBadRequestException($request, "Required POST field image is empty or not set.");
        }
        $uploadedFile = $uploadedFiles['image'];
        if ($uploadedFile->getError() === UPLOAD_ERR_OK) {
            $mime_type = $uploadedFile->getClientMediaType();
            if (!in_array($mime_type, ["image/png", "image/gif", "image/jpeg", "image/svg+xml"])) {
                throw new HttpBadRequestException($request, "Must be png, gif or jpeg you supplied ".$mime_type);
            }
        } else {
            throw new HttpBadRequestException($request, "Required POST field image is empty or not set.");
        }
		if (!class_exists('Imagick')) {
			throw new HttpInternalServerErrorException($request, "This server doesn't support image/svg+xml. Please submit a jpg, png or gif.");
		}
        if ($mime_type == "image/svg+xml") {
			$image_stream = $uploadedFile->getStream();
			if (substr($image_stream, 0, 5) != "<?xml") {
				$image_stream = '<?xml version="1.0" encoding="UTF-8" standalone="no"?>'.$image_stream;
			}
            $im = new Imagick();
            $im->readImageBlob($image_stream);
			$im->setImageFormat("png");
            $image_data = $im->getImageBlob();
            $mime_type = "image/png";
            $im->clear();
            $im->destroy();
        } else {
			$image_stream = $uploadedFile->getStream();
			
			$imagick = new Imagick();
			$imagick->readImageBlob($image_stream);
			$imagick->stripImage();
			// Compress image (i guess 25 is quite fair, it gets pixelated anyway)
			$imagick->setImageCompressionQuality(25);
			$imagick->posterizeImage(8, \Imagick::DITHERMETHOD_RIEMERSMA);
			
			try {
				$orientation = $imagick->getImageOrientation();

				switch($orientation) {
					case imagick::ORIENTATION_BOTTOMRIGHT:
						$imagick->rotateimage("#000", 180); // rotate 180 degrees
					break;

					case imagick::ORIENTATION_RIGHTTOP:
						$imagick->rotateimage("#000", 90); // rotate 90 degrees CW
					break;

					case imagick::ORIENTATION_LEFTBOTTOM:
						$imagick->rotateimage("#000", -90); // rotate 90 degrees CCW
					break;
				}
			} catch (Exception $e) {
				// Ignore Orientation has not been set
			}
			if ($mime_type === "image/jpeg")
			{
				$imagick->setImageFormat('jpeg');
				$imagick->setSamplingFactors(array('2x2', '1x1', '1x1'));
				$profiles = $imagick->getImageProfiles("icc", true);
				$imagick->stripImage();
				if(!empty($profiles)) {
					$imagick->profileImage('icc', $profiles['icc']);
				}
				$imagick->setInterlaceScheme(Imagick::INTERLACE_JPEG);
				$imagick->setColorspace(Imagick::COLORSPACE_SRGB);
			}
			else if ($mime_type === "image/png")
			{
				$imagick->setImageFormat('png');
			}
			else if ($mime_type === "image/gif")
			{
				$imagick->setImageFormat('gif');
			}
			$image_data = $imagick->getImageBlob();
			$imagick->destroy();
        }

        $params = (array) $request->getParsedBody();
        $from_name = (!empty($params["from"])) ? (string) $params["from"] : "printerclub";
        $description = (!empty($params["description"])) ? (string) $params["description"] : null;

        $printer = $request->getAttribute("printer");

        $printed = PrinterConnection::to($printer["printer_uri"])->printImage($printer["printer_uri"], $image_data, $mime_type, $from_name);

        if ($printed) {
            PrintLog::add($user_id, $printer_id, 'api_print_image', $from_name, $description, $request->getAttribute("link"));
        }

        $output = ["printer_id" => $printer_id, "image_size" => $uploadedFile->getSize(), "image_type" => $uploadedFile->getClientMediaType(), "printed" => $printed];

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response->withStatus(200)
                ->withHeader('Content-Type', 'application/json');
    })->setName('print-image');
})->add($mw_printing);