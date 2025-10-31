<?php

namespace App\Services;

use App\Entity\ExcludedIngredient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Helpers\Helpers;
use App\Services\GlobalService;
use App\Util\SlugGenerator;
use Exception;

class ExcludedIngredientService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GlobalService $globalService,
        private ValidatorInterface $validator
    ) {}

    public function createExcludedIngredient(Request $request): ExcludedIngredient
    {
        $data = $request->request->all();
        $image = $request->files->get('image') ?? null;

        unset($data['image']);
        $excludedIngredient = $this->globalService->PersistEntityDenormalizer($data, ExcludedIngredient::class);

        if ($image instanceof UploadedFile) {
            $excludedIngredient->setImageFile($image);
        } else {
            throw new Exception('No Image Provided');
        }

        $this->entityManager->persist($excludedIngredient);

        $errors = $this->validator->validate($excludedIngredient);
        if (count($errors) > 0) {
            throw new \Exception((string)$errors);
        }

        $this->entityManager->flush();

        return $excludedIngredient;
    }

    public function updateExcludedIngredient(Request $request, $id): ExcludedIngredient
    {
        $data = Helpers::parseMultipartFormData($request);
        $image = $request->files->get('image') ?? null;

        $excludedIngredient = $this->entityManager->getRepository(ExcludedIngredient::class)->find($id);

        if (!$excludedIngredient) {
            throw new Exception("ExcludedIngredient not found");
        }

        unset($data['image']);
        $this->globalService->UpdateEntityDenormalizer($excludedIngredient, $data, ExcludedIngredient::class);

        if ($image instanceof UploadedFile) {
            $excludedIngredient->setImageFile($image);
        }

        $errors = $this->validator->validate($excludedIngredient);
        if (count($errors) > 0) {
            throw new \Exception((string)$errors);
        }

        $this->entityManager->flush();

        return $excludedIngredient;
    }
}
