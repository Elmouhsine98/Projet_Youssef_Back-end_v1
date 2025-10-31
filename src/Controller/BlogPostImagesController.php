<?php

namespace App\Controller;

use App\Entity\BlogPostImages;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BlogPostImagesController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route("api/post-image", defaults: ['_api_resource_class' => BlogPostImages::class], name: "add_post_image")]
    public function addimage(Request $request)
    {
        $post = new BlogPostImages();

        if ($request->getMethod() == 'POST') {

            $uploadedFile = $request->files->get("file");
            if (!$uploadedFile) {
                throw new BadRequestHttpException('file is required');
            }

            $post->setImageFile($uploadedFile);
            $this->entityManager->persist($post);
            $this->entityManager->flush();
            return $this->json(['link' =>  $this->getParameter('upload_url') . 'blog_post_images/' . $post->getImage()]);
        }
    }


    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route("api/upload-image", defaults: ['_api_resource_class' => BlogPostImages::class], name: "up_post_image")]
    public function uploadimage(Request $request)
    {
        if ($request->getMethod() == 'POST') {
            $uploadedFiles = $request->files->get("files");

            if (!$uploadedFiles) {
                throw new BadRequestHttpException('files are required');
            }

            $uploadedFileNames = [];

            foreach ($uploadedFiles as $file) {
                if ($file instanceof UploadedFile) {
                    $post = new BlogPostImages();
                    $post->setImageFile($file);
                    $this->entityManager->persist($post);
                    $uploadedFileNames[] = $post->getImage();
                }
            }

            $this->entityManager->flush();

            $response = [
                'data' => [
                    'files' => $uploadedFileNames,
                    'error' => 0,
                    'msg' => 'Files uploaded successfully',
                ],
            ];

            return $this->json($response);
        }
    }
}
