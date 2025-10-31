<?php

namespace App\Controller;

use App\Entity\OfflineOrder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Encoder\XmlEncoder;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\GetSetMethodNormalizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use App\Services\PriceFormatter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OfflinePaymentController extends AbstractController
{
    public function __construct(protected MailerInterface $mailer, protected EntityManagerInterface $entityManager, protected PriceFormatter $priceFormatter)
    {
        $mailer = $this->mailer;
        $entityManager = $this->entityManager;
        $priceFormatter = $this->priceFormatter;
    }


    public function orderMail(string $email, string $ref)
    {
        try {
            $lastOrder = $this->entityManager->getRepository(OfflineOrder::class)->findOneBy(['reference' => $ref]);

            $admin = 'argori.info@gmail.com';
            $user = $email;

            // ---------- Admin Email
            $email = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($admin)
                ->htmlTemplate("order/admin-order-details.html.twig")
                ->subject('Nouvelle Commande')
                ->context([
                    'order' => $lastOrder,
                    'priceFormatter' => $this->priceFormatter,
                ]);

            $this->mailer->send($email);

            // ---------- User Email
            $userEmail = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($user)
                ->htmlTemplate("order/user-order-details.html.twig")
                ->subject('Votre commande sur Argori a été reçue')
                ->context([
                    'order' => $lastOrder,
                    'priceFormatter' => $this->priceFormatter,
                ]);

            $this->mailer->send($userEmail);
        } catch (TransportExceptionInterface $th) {
            $th->getMessage();
        }

        return new Response("Email send avec succée");
    }


    #[Route('/offline/payments/cmi/ok', name: 'payments_cmi_ok', methods: ['POST', 'GET'])]
    public function cmiOk(Request $request)
    {
        if (!$this->hashIsValid($request)) {
            dump('Security Alert. The digital signature is not valid.1');
            exit();
        }

        return new JsonResponse();
    }

    #[Route('/offline/payments/cmi/fail', name: 'payments_cmi_fail', methods: ['POST', 'GET'])]
    public function cmiFail(Request $request): RedirectResponse|Response
    {
        if (!$this->hashIsValid($request)) {
            dump('Security Alert. The digital signature is not valid.2');
            exit();
        }

        return new JsonResponse(null, Response::HTTP_NOT_ACCEPTABLE); //406
    }

    #[Route('/offline/payments/cmi/okfail', name: 'payments_cmi_okfail', methods: ['POST', 'GET'])]
    public function okFail(Request $request)
    {
        $url = $this->getParameter('front_url');

        $postData = $request->request->all();
        if ($postData) {
            $actualHash = $this->getCmiHash($postData);
            $retrievedHash = $postData["HASH"];
            if ($retrievedHash == $actualHash && $postData["ProcReturnCode"] == "00") {
                $response = "HASH is successfull";

                return $this->redirect("$url/offline/payments/cmi/ok");
            } else {
                $response = "Security Alert. The digital signature is not valid";

                return $this->redirect("$url/offline/payments/cmi/fail");
            }
        } else {
            $response = "No Data POST";
        }

        return new JsonResponse([
            'data' => $response,
        ]);
    }

    #[Route('/offline/callback', name: 'payments_callback', methods: ['POST'])]
    public function callback(Request $request)
    {
        $res = "";
        $postData = $request->request->all();

        if ($postData) {
            $actualHash = $this->getCmiHash($postData);
            $retrievedHash = $postData["HASH"];

            if ($retrievedHash == $actualHash) {

                if ($postData["ProcReturnCode"] == "00") {
                    $res = "ACTION=POSTAUTH";
                    $this->entityManager->getRepository(OfflineOrder::class)->updatePaymentStatus($postData["oid"], 'ok');
                    $this->orderMail($postData["email"], $postData["oid"]);
                } else {
                    $res = "APPROVED";
                    $this->entityManager->getRepository(OfflineOrder::class)->updatePaymentStatus($postData["oid"], 'ok');
                    $this->orderMail($postData["email"], $postData["oid"]);
                }
            } else {
                $res = "FAILURE";
                $this->entityManager->getRepository(OfflineOrder::class)->updatePaymentStatus($postData["oid"], 'fail');
            }
        }

        return new Response($res);
    }


    #[IsGranted('ROLE_USER', message: 'You are not authorized to access this resource.')]
    #[Route('api/offline/payments/cmi', name: 'payments_cmi', methods: ['POST'])]
    public function cmi(Request $request)
    {
        $callbackUrl = $this->generateUrl('payments_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $okFailUrl = $this->generateUrl('payments_cmi_okfail', [], UrlGeneratorInterface::ABSOLUTE_URL);

        $url = $this->getParameter('front_url');

        $POST = [
            "clientid" => $_ENV["CMI_TEST_CLIENT_ID"],
            "amount" => $request->request->get('totalPrice'),
            "okUrl" => $okFailUrl,
            "failUrl" => $okFailUrl,
            "trantype" => "PreAuth",
            "shopurl" => $url,
            "rnd" => microtime(),
            "CallbackURL" => $callbackUrl,
            "currency" => '504',
            "storetype" => '3D_PAY_HOSTING',
            "hashAlgorithm" => 'ver3',
            "lang" => 'fr',
            "refreshtime" => '5',
            "BillToName" => $request->request->get('BillToName'),
            "BillToStreet1" => $request->request->get('BillToStreet'),
            "BillToCountry" => 'Maroc',
            "email" => $request->request->get('email'),
            "tel" => $request->request->get('telephone'),
            "encoding" => 'UTF-8',
            "oid" => $request->request->get('reference'),
        ];

        $dataSanitized = $this->sanitizeCmiInput($POST, ["BillToCity", "BillToName", "tel", "BillToStreet1",  "BillToCompany"]);
        $data = array_merge($POST, $dataSanitized);
        $data = $this->convertData($data);
        $hash = $this->getCmiHash($data);
        $data['HASH'] = $hash;
        return new JsonResponse([
            'url' => 'https://testpayment.cmi.co.ma/fim/est3Dgate',
            // 'url' => 'https://payment.cmi.co.ma/fim/est3Dgate',
            'data' => $data,
        ]);
    }

    public function convertData($params)
    {
        $encoders = array(new XmlEncoder(), new JsonEncoder());
        $normalizers = array(new GetSetMethodNormalizer());
        $serializer = new Serializer($normalizers, $encoders);
        $jsonContent = $serializer->serialize($params, 'json');
        $data = (array)json_decode($jsonContent);
        foreach ($data as $key => $value) {
            $data[$key] = trim(html_entity_decode($value));
        }
        return $data;
    }

    private function getCmiHash($POST)
    {
        $storeKey = $_ENV["CMI_TEST_STORE_KEY"];

        $postParams = array_keys($POST);
        natcasesort($postParams);

        $hashval = "";
        foreach ($postParams as $param) {
            $paramValue = trim(html_entity_decode(preg_replace("/\n$/", "", $POST[$param]), ENT_QUOTES, 'UTF-8'));
            $escapedParamValue = str_replace("|", "\\|", str_replace("\\", "\\\\", $paramValue));
            $escapedParamValue = preg_replace('/document(.)/i', 'document.', $escapedParamValue);

            $lowerParam = strtolower($param);
            if ($lowerParam != "hash" && $lowerParam != "encoding") {
                $hashval = $hashval . $escapedParamValue . "|";
            }
        }

        $escapedStoreKey = str_replace("|", "\\|", str_replace("\\", "\\\\", $storeKey));
        $hashval = $hashval . $escapedStoreKey;
        $calculatedHashValue = hash('sha512', $hashval);

        return base64_encode(pack('H*', $calculatedHashValue));
    }

    public function unaccent($string)
    {
        $value = trim(html_entity_decode($string, ENT_QUOTES, 'UTF-8'));
        return preg_replace('~&([a-z]{1,2})[a-z]+(acute|cedil|circ|grave|lig|orn|ring|slash|th|tilde|uml);~i', '$1', htmlentities($value, ENT_QUOTES, 'UTF-8'));
    }

    public function hashIsValid(Request $request)
    {
        $POST = $request->request->all();
        $actualHash = $this->getCmiHash($POST);
        $HASH = $request->request->get('HASH');

        return $actualHash !== $HASH;
    }

    public function remove_accent($str)
    {
        $a = array('À', 'Á', 'Â', 'Ã', 'Ä', 'Å', 'Æ', 'Ç', 'È', 'É', 'Ê', 'Ë', 'Ì', 'Í', 'Î', 'Ï', 'Ð', 'Ñ', 'Ò', 'Ó', 'Ô', 'Õ', 'Ö', 'Ø', 'Ù', 'Ú', 'Û', 'Ü', 'Ý', 'ß', 'à', 'á', 'â', 'ã', 'ä', 'å', 'æ', 'ç', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ñ', 'ò', 'ó', 'ô', 'õ', 'ö', 'ø', 'ù', 'ú', 'û', 'ü', 'ý', 'ÿ', 'Ā', 'ā', 'Ă', 'ă', 'Ą', 'ą', 'Ć', 'ć', 'Ĉ', 'ĉ', 'Ċ', 'ċ', 'Č', 'č', 'Ď', 'ď', 'Đ', 'đ', 'Ē', 'ē', 'Ĕ', 'ĕ', 'Ė', 'ė', 'Ę', 'ę', 'Ě', 'ě', 'Ĝ', 'ĝ', 'Ğ', 'ğ', 'Ġ', 'ġ', 'Ģ', 'ģ', 'Ĥ', 'ĥ', 'Ħ', 'ħ', 'Ĩ', 'ĩ', 'Ī', 'ī', 'Ĭ', 'ĭ', 'Į', 'į', 'İ', 'ı', 'Ĳ', 'ĳ', 'Ĵ', 'ĵ', 'Ķ', 'ķ', 'Ĺ', 'ĺ', 'Ļ', 'ļ', 'Ľ', 'ľ', 'Ŀ', 'ŀ', 'Ł', 'ł', 'Ń', 'ń', 'Ņ', 'ņ', 'Ň', 'ň', 'ŉ', 'Ō', 'ō', 'Ŏ', 'ŏ', 'Ő', 'ő', 'Œ', 'œ', 'Ŕ', 'ŕ', 'Ŗ', 'ŗ', 'Ř', 'ř', 'Ś', 'ś', 'Ŝ', 'ŝ', 'Ş', 'ş', 'Š', 'š', 'Ţ', 'ţ', 'Ť', 'ť', 'Ŧ', 'ŧ', 'Ũ', 'ũ', 'Ū', 'ū', 'Ŭ', 'ŭ', 'Ů', 'ů', 'Ű', 'ű', 'Ų', 'ų', 'Ŵ', 'ŵ', 'Ŷ', 'ŷ', 'Ÿ', 'Ź', 'ź', 'Ż', 'ż', 'Ž', 'ž', 'ſ', 'ƒ', 'Ơ', 'ơ', 'Ư', 'ư', 'Ǎ', 'ǎ', 'Ǐ', 'ǐ', 'Ǒ', 'ǒ', 'Ǔ', 'ǔ', 'Ǖ', 'ǖ', 'Ǘ', 'ǘ', 'Ǚ', 'ǚ', 'Ǜ', 'ǜ', 'Ǻ', 'ǻ', 'Ǽ', 'ǽ', 'Ǿ', 'ǿ');
        $b = array('A', 'A', 'A', 'A', 'A', 'A', 'AE', 'C', 'E', 'E', 'E', 'E', 'I', 'I', 'I', 'I', 'D', 'N', 'O', 'O', 'O', 'O', 'O', 'O', 'U', 'U', 'U', 'U', 'Y', 's', 'a', 'a', 'a', 'a', 'a', 'a', 'ae', 'c', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'n', 'o', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'y', 'y', 'A', 'a', 'A', 'a', 'A', 'a', 'C', 'c', 'C', 'c', 'C', 'c', 'C', 'c', 'D', 'd', 'D', 'd', 'E', 'e', 'E', 'e', 'E', 'e', 'E', 'e', 'E', 'e', 'G', 'g', 'G', 'g', 'G', 'g', 'G', 'g', 'H', 'h', 'H', 'h', 'I', 'i', 'I', 'i', 'I', 'i', 'I', 'i', 'I', 'i', 'IJ', 'ij', 'J', 'j', 'K', 'k', 'L', 'l', 'L', 'l', 'L', 'l', 'L', 'l', 'l', 'l', 'N', 'n', 'N', 'n', 'N', 'n', 'n', 'O', 'o', 'O', 'o', 'O', 'o', 'OE', 'oe', 'R', 'r', 'R', 'r', 'R', 'r', 'S', 's', 'S', 's', 'S', 's', 'S', 's', 'T', 't', 'T', 't', 'T', 't', 'U', 'u', 'U', 'u', 'U', 'u', 'U', 'u', 'U', 'u', 'U', 'u', 'W', 'w', 'Y', 'y', 'Y', 'Z', 'z', 'Z', 'z', 'Z', 'z', 's', 'f', 'O', 'o', 'U', 'u', 'A', 'a', 'I', 'i', 'O', 'o', 'U', 'u', 'U', 'u', 'U', 'u', 'U', 'u', 'U', 'u', 'A', 'a', 'AE', 'ae', 'O', 'o');
        return str_replace($a, $b, $str);
    }

    function removeSpecialCharsAndSpaces($str)
    {

        return strtolower(preg_replace(
            array('/[^a-zA-Z0-9 ]/'),
            array(''),
            trim($this->remove_accent($str))
        ));
    }

    function sanitizeCmiInput($input, array $keysToSanitize = [])
    {

        if (is_array($input)) :
            foreach ($input as $key => $value) :
                if ($keysToSanitize) {
                    if (in_array($key, $keysToSanitize))  $result[$key] = $this->sanitizeCmiInput($value);
                } else {

                    $result[$key] = $this->sanitizeCmiInput($value);
                }
            endforeach;
        else :
            $result = $this->removeSpecialCharsAndSpaces($input);
            $result = htmlentities($result, ENT_QUOTES, 'UTF-8');
        endif;

        return $result;
    }
}
