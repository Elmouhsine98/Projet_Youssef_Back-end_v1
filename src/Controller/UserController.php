<?php

namespace App\Controller;

use App\Entity\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Services\UserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UserController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserService $userService,
        private UserPasswordHasherInterface $passwordEncoder,
        private UserRepository $userRepository
    ) {}

    public function __invoke(Request $request): Response
    {
        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['name' => 'ROLE_USER']);
        $request->request->set('roles', ['ROLE_USER']);
        $request->request->set('role', "api/roles/{$role->getId()}");

        $this->userService->createUser($request);

        return new Response('User added successfully', Response::HTTP_CREATED);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/admin/signup', name: 'new_admin', methods: ['POST'])]
    public function newAdmin(Request $request): Response
    {
        // $role = $this->entityManager->getRepository(Role::class)->findOneBy(['name' => 'ROLE_USER']);
        // $request->request->set('role', $role);

        $request->request->set('roles', ['ROLE_ADMIN']);
        $this->userService->createUser($request);

        return new Response('Admin added successfully', Response::HTTP_CREATED);
    }

    // #[Route('api/user/update/{id}', name: 'update_ENTITYNAME', methods: ['PUT'])]
    public function __invokePUT(Request $request, $id): Response
    {
        try {
            $this->userService->updateUser($request, $id);
            return new Response('User updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route('api/user/check-user-info/{userId}', name: 'check_user_info', methods: ['GET'])]
    public function checkUserInfo($userId): JsonResponse
    {
        $hasNomPrelastName = $this->entityManager->getRepository(User::class)->checkUserInfo($userId);

        $responseMessage = $hasNomPrelastName ? 'true' : 'false';

        return $this->json(['result' => $responseMessage]);
    }

    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route("api/users/byroles/{role}", methods: ["GET"])]
    public function getUsersWithRoleAdmin($role)
    {
        return $this->json($this->userService->getUserbyRole($this->userRepository, $role));
    }

    // #[IsGranted('ROLE_USER', message: 'You are not authorized to access this resource.')]
    // #[Route("api/edit-password", methods: ["POST"], name: "edit_password")]
    public function editPassword(Request $request, UserPasswordHasherInterface $passwordHasher): JsonResponse
    {
        /**  @var User $user */
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        $currentPassword = $data['currentPassword'] ?? null;
        $newPassword = $data['newPassword'] ?? null;

        if (!$currentPassword || !$newPassword) {
            return $this->json([
                'message' => "Les champs 'mot de passe actuel' et 'nouveau mot de passe' sont requis.",
                'status' => false,
            ], Response::HTTP_BAD_REQUEST);
        }

        if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
            return $this->json([
                'message' => "L'ancien mot de passe est incorrect.",
                'status' => false,
            ], Response::HTTP_BAD_REQUEST);
        }

        $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
        $this->entityManager->flush();

        return $this->json([
            'message' => "Le mot de passe a été modifié avec succès.",
            'status' => true,
        ]);
    }


    public function forgottenPassword(MailerInterface $mailer, Request $request, TokenGeneratorInterface $tokenGenerator): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $result = $this->userService->handleForgotPassword($data["email"], $mailer, $tokenGenerator);

        return $this->json($result);
    }

    #[Route("reset_password/{token}", name: "reset_password")]
    public function resetPassword(string $token, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $result = $this->userService->handleResetPassword($token, $data["password"]);
        return $this->json($result);
    }
}
