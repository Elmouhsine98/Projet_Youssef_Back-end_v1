<?php

namespace App\Security\Voter;

use App\Entity\Route;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class RouteVoter extends Voter
{
    const ACCESS_ROUTE = 'ACCESS_ROUTE';

    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    protected function supports(string $attribute, $subject): bool
    {
        // This voter votes on 'ACCESS_ROUTE' attribute for Route entities or route names
        if ($attribute !== self::ACCESS_ROUTE) {
            return false;
        }

        return $subject instanceof Route || is_string($subject);
    }

    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        // if (false) {

        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }
        // Convert subject to Route object if it's a string (route name)
        if (is_string($subject)) {
            $route = $this->entityManager->getRepository(Route::class)->findOneBy(['name' => $subject]);
        } else {
            $route = $subject;
        }

        if (!$route instanceof Route) {
            return false;
        }

        $userRoles = $user->getRole();
        $this->entityManager->initializeObject($userRoles);

        foreach ($route->getRoles() as $allowedRole) {
            if ($allowedRole->getName() === $user->getRole()->getName()) {
                return true;
            }
        }

        return false;
        // }
        // return true;
    }
}
