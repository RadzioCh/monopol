<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class RegistrationController extends AbstractController
{
    #[Route('/rejestracja', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
    ): Response {
        $data = [
            'name' => trim((string) $request->request->get('name', '')),
            'email' => strtolower(trim((string) $request->request->get('email', ''))),
            'password' => (string) $request->request->get('password', ''),
        ];
        $errors = [];

        if ($request->isMethod('POST')) {
            $constraints = new Assert\Collection([
                'name' => [new Assert\NotBlank(), new Assert\Length(min: 2, max: 80)],
                'email' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)],
                'password' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 8, max: 20),
                    new Assert\Regex(pattern: '/\p{Lu}/u', message: 'Hasło musi zawierać co najmniej jedną wielką literę.'),
                    new Assert\Regex(pattern: '/\p{Nd}/u', message: 'Hasło musi zawierać co najmniej jedną cyfrę.'),
                    new Assert\Regex(pattern: '/[\p{P}\p{S}]/u', message: 'Hasło musi zawierać co najmniej jeden znak specjalny.'),
                ],
            ]);
            foreach ($validator->validate($data, $constraints) as $error) {
                $errors[] = $error->getPropertyPath().': '.$error->getMessage();
            }

            if (!$request->isMethod('POST') || !hash_equals((string) $request->getSession()->get('_csrf_registration'), (string) $request->request->get('_csrf_token'))) {
                $errors[] = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';
            }

            if (!$errors) {
                $user = (new User())->setEmail($data['email'])->setDisplayName($data['name']);
                $user->setPassword($passwordHasher->hashPassword($user, $data['password']));
                $entityManager->persist($user);
                try {
                    $entityManager->flush();
                    $this->addFlash('success', 'Konto utworzone. Możesz się zalogować.');
                    return $this->redirectToRoute('app_login');
                } catch (UniqueConstraintViolationException $exception) {
                    $errors[] = preg_match("/for key '(?:game_user\\.)?uniq_game_user_display_name'$/i", $exception->getMessage())
                        ? 'Ten login jest już zajęty.'
                        : 'Konto z tym adresem e-mail już istnieje.';
                }
            }
        }

        $csrfToken = bin2hex(random_bytes(32));
        $request->getSession()->set('_csrf_registration', $csrfToken);

        return $this->render('security/register.html.twig', [
            'data' => $data,
            'errors' => $errors,
            'csrf_token' => $csrfToken,
        ]);
    }
}
