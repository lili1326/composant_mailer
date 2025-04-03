<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Form\ContactType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Doctrine\ORM\EntityManagerInterface;
use DateTimeImmutable;

class ContactController extends AbstractController
{
   
    #[Route('/contact', name: 'app_contact')]
    public function index(Request $request, EntityManagerInterface $em, MailerInterface $mailer): Response
    {
        $contact = new Contact();
        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Définir la date
            $contact->setCreatedAt(new \DateTimeImmutable());

            // Sauvegarder dans la base de données
            $em->persist($contact);
            $em->flush();

            // Créer l’email avec un template
            $email = (new TemplatedEmail())
                ->from(new Address('noreply@monsite.com', 'Mon Site'))
                ->to($contact->getEmail())
                ->subject('Confirmation de votre message')
                ->htmlTemplate('emails/confirmation.html.twig')
                ->context([
                    'contact' => $contact
                ])

             // image intégrée dans le corps du mail
                ->embedFromPath(
                    $this->getParameter('kernel.project_dir') . '/public/images/logo.png',
                    'logo_cid'
                );

                // Pièce jointe PDF si existante ( pas fini)
                $pdfPath = $this->getParameter('kernel.project_dir') . '/public/pdf/Reponse.pdf';

                if (file_exists($pdfPath)) {
                    $email->attachFromPath($pdfPath, 'Reponse.pdf', 'application/pdf');
                }

             
            // Envoyer l’email
            $mailer->send($email);

            // Afficher un message flash
            $this->addFlash('success', 'Un email de confirmation vous a été envoyé !');

            // Redirection pour éviter double soumission
            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}