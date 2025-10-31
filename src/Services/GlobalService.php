<?php



namespace App\Services;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use App\Helpers\Helpers;
use DateTime;
use DateTimeImmutable;
use ReflectionClass;

class GlobalService extends AbstractController
{
    public function __construct(
        private DenormalizerInterface $denormalizer,
        private EntityManagerInterface $entityManager,
        private UserRepository $driverRepository,
        private ParameterBagInterface $params,
        private RequestStack $requestStack,
        private Helpers $helpers,
        private SerializerInterface $serializer,
        private ParameterBagInterface $parameters,
    ) {}


    public function PersistEntityDenormalizer(array $data, string $entityClass)
    {
        return $this->denormalizer->denormalize($data, $entityClass, 'json');
    }

    public function UpdateEntityDenormalizer(object $targetEntity, array $data, string $entityClass)
    {
        if (property_exists($targetEntity, 'updatedAt')) {
            $targetEntity->setUpdatedAt(new DateTimeImmutable());
        }

        return $this->denormalizer->denormalize($data, $entityClass, 'json', [AbstractNormalizer::OBJECT_TO_POPULATE => $targetEntity]);
    }


    // public function sendPhone($number_phone)
    // {
    //     $account_sid = $this->params->get('twilio_account_sid');
    //     $auth_token = $this->params->get('twilio_auth_token');
    //     $twilio_number = "+33755535797";

    //     $client = new Client($account_sid, $auth_token);

    //     try {

    //         $code  = rand(1000, 9999);

    //         $expirationTime = time() + 300; // Code expires in 5 minutes (300 seconds)
    //         $session = $this->requestStack->getSession();
    //         // Store the code and its expiration time in the session
    //         $session->set('verification_code', $code);
    //         $session->set('verification_code_expiration', $expirationTime);
    //         $client->messages->create(
    //             $number_phone,
    //             array(
    //                 'from' => $twilio_number,
    //                 'body' => "votre code de validation " . $code
    //             )
    //         );

    //         return  $number_phone;
    //     } catch (Exception $e) {
    //         echo "Error: " . $e->getMessage();
    //     }
    // }

    public function verifyCode($request)
    {
        $session = $this->requestStack->getSession();
        $enteredCode = $request->request->get('code');
        $expectedCode =  $session->get('verification_code');
        $expirationTime = $session->get('verification_code_expiration');

        if (time() <= $expirationTime && $enteredCode === $expectedCode) {
            return new Response('Valid code ', Response::HTTP_OK);
        } elseif (time() > $expirationTime) {
            return new Response('Votre code est expiré', Response::HTTP_BAD_REQUEST);
        } else {
            return new Response('Votre code est expiré', Response::HTTP_BAD_REQUEST);
        }
    }

    public function convertDataTypess(array $data, string $entityClass): array
    {
        $reflectionClass = new ReflectionClass($entityClass);
        $properties = $reflectionClass->getProperties();

        foreach ($properties as $property) {
            $propertyName = $property->getName();

            // Check if the property exists in the data array
            if (array_key_exists($propertyName, $data)) {
                // dd($property);
                $type = $property->getType()->getName();
                // dd($type);

                // Skip if no type is set or the type is not built-in (like an object)
                if (!$type) {
                    continue;
                }

                // Convert based on detected type
                switch ((string) $type) {
                    case 'int':
                        $data[$propertyName] = (int) $data[$propertyName];
                        break;
                    case 'float':
                        $data[$propertyName] = (float) $data[$propertyName];
                        break;
                    case 'bool':
                        $data[$propertyName] = filter_var($data[$propertyName], FILTER_VALIDATE_BOOLEAN);
                        break;
                    case 'string':
                        $data[$propertyName] = (string) $data[$propertyName];
                        break;
                    case DateTimeImmutable::class:
                    case DateTime::class:
                        $data[$propertyName] = new DateTimeImmutable($data[$propertyName]);
                        break;
                    default:
                        // Handle nested entity types if the type is a class
                        if (class_exists((string) $type) && is_array($data[$propertyName])) {
                            // dd('---------');
                            dd($data[$propertyName]);
                            // Recursive call to convert data types for the nested entity
                            $data[$propertyName] = $this->convertDataTypes($data[$propertyName], (string) $type);
                        }
                        break;
                }
            }
        }

        return $data;
    }


    public function convertDataTypes(array $data, string $entityClass): array
    {
        $reflectionClass = new \ReflectionClass($entityClass);
        $properties = $reflectionClass->getProperties();

        foreach ($properties as $property) {
            $propertyName = $property->getName();

            // Check if the property exists in the data array
            if (array_key_exists($propertyName, $data)) {
                $type = $property->getType()->getName();

                // Skip if no type is set
                if (!$type) {
                    continue;
                }

                // Convert based on detected type
                switch ((string) $type) {
                    case 'int':
                        $data[$propertyName] = (int) $data[$propertyName];
                        break;
                    case 'float':
                        $data[$propertyName] = (float) $data[$propertyName];
                        break;
                    case 'bool':
                        $data[$propertyName] = filter_var($data[$propertyName], FILTER_VALIDATE_BOOLEAN);
                        break;
                    case 'string':
                        // Ensure string conversion, especially for fields like 'fromKm' and 'toKm'
                        $data[$propertyName] = (string) $data[$propertyName];
                        break;
                    case \DateTimeImmutable::class:
                    case \DateTime::class:
                        $data[$propertyName] = new \DateTimeImmutable($data[$propertyName]);
                        break;
                    default:
                        // Handle nested entity types if the type is a class
                        if (class_exists((string) $type) && is_array($data[$propertyName])) {
                            // Recursive call for individual nested entity
                            $data[$propertyName] = $this->convertDataTypes($data[$propertyName], (string) $type);
                        } elseif (is_array($data[$propertyName])) {
                            // Handle arrays of nested entities or data structures
                            foreach ($data[$propertyName] as $key => $value) {
                                if (is_array($value)) {
                                    $data[$propertyName][$key] = $this->convertBasicTypes($value);
                                }
                            }
                        }
                        break;
                }
            }
        }

        return $data;
    }



    /**
     * Detects the class of a nested entity based on array structure.
     */
    private function detectNestedEntityClass(array $data): ?string
    {
        // Add logic here to detect entity class based on keys or other indicators
        // For example, map known structures to entity classes if needed
        // Return the fully qualified class name of the detected entity
        return null;
    }

    /**
     * Convert basic types inside arrays, for example, arrays of simple key-value pairs.
     */
    private function convertBasicTypes(array $data): array
    {
        foreach ($data as $key => $value) {
            // Check if the value is a numeric string and convert to appropriate type
            if (is_numeric($value)) {
                $data[$key] = strpos((string)$value, '.') !== false ? (float)$value : (int)$value;
            } elseif (is_string($value)) {
                // Convert string representations of booleans to actual booleans
                if (strtolower($value) === 'true' || strtolower($value) === 'false') {
                    $data[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                }
            } elseif (is_array($value)) {
                // Recursively convert nested arrays
                $data[$key] = $this->convertBasicTypes($value);
            }
        }
        return $data;
    }
}
