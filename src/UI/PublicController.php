<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Cms89\Classifieds\Application\ContactRelay;
use Cms89\Classifieds\Application\PhotoStorage;
use Cms89\Classifieds\Domain\ListingRepository;
use Cms89\Cms\Content\Contracts\BlockPage;
use Cms89\Cms\Forms\Contracts\ClientNetwork;
use Cms89\Cms\Identity\Contracts\CurrentIdentity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(name: 'cms89_classifieds_')]
final class PublicController extends AbstractController
{
    public function __construct(private readonly ClassifiedsPages $pages)
    {
    }

    #[Route('/features/classifieds', name: 'index', methods: ['GET'])]
    public function index(BoardView $board, #[MapQueryString] BrowseQuery $query = new BrowseQuery()): Response
    {
        return $this->render('@Cms89Classifieds/index.html.twig', $board->collection($query));
    }

    #[Route('/classifieds/{id}', name: 'show', requirements: ['id' => '[a-f0-9]{32}'], methods: ['GET'])]
    #[Route('/{pageSlug}/listings/{id}', name: 'page_show', requirements: ['pageSlug' => BlockPage::SLUG, 'id' => '[a-f0-9]{32}'], methods: ['GET'])]
    public function show(
        string $id,
        BoardView $board,
        ListingRepository $listings,
        ContactRelay $relay,
        ?string $pageSlug = null,
    ): Response {
        $settings = $board->settings();
        $listing = $listings->findPublished($id, new \DateTimeImmutable()) ?? throw $this->createNotFoundException();

        $view = $this->pages->present($this->pages->mount($pageSlug), '@Cms89Classifieds/show.html.twig', ['board' => $settings, 'listing' => $listing, 'can_contact' => $relay->hasRecipient($listing)]);

        return $this->render($view->template, $view->parameters);
    }

    #[Route('/classifieds/{id}/contact', name: 'contact', requirements: ['id' => '[a-f0-9]{32}'], methods: ['GET', 'POST'])]
    #[Route('/{pageSlug}/listings/{id}/contact', name: 'page_contact', requirements: ['pageSlug' => BlockPage::SLUG, 'id' => '[a-f0-9]{32}'], methods: ['GET', 'POST'])]
    public function contact(
        string $id,
        Request $request,
        BoardView $board,
        ListingRepository $listings,
        ContactRelay $relay,
        CurrentIdentity $identity,
        TranslatorInterface $translations,
        #[Target('cms89_classifieds_contact.limiter')] RateLimiterFactoryInterface $limiter,
        ?string $pageSlug = null,
    ): Response {
        $mount = $this->pages->mount($pageSlug);
        $settings = $board->settings();
        $listing = $listings->findPublished($id, new \DateTimeImmutable()) ?? throw $this->createNotFoundException();

        if (!$relay->hasRecipient($listing)) {
            throw $this->createNotFoundException();
        }

        $form = $this->createForm(ContactType::class, ['email' => $identity->email()], [
            'language' => $settings['locale'], 'csrf_token_id' => 'classifieds_contact_'.$id,
        ])->handleRequest($request);
        $status = Response::HTTP_OK;
        if ($form->isSubmitted()) {
            $status = Response::HTTP_UNPROCESSABLE_ENTITY;
            if ($form->isValid()) {
                // Only replies about to be sent count: a refused security check or a typo does not use the quota.
                $limit = $limiter->create(ClientNetwork::of($request))->consume();
                if (!$limit->isAccepted()) {
                    throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
                }
                try {
                    $data = $form->getData();
                    $listing = $listings->findPublished($id, new \DateTimeImmutable()) ?? throw $this->createNotFoundException();
                    $relay->send($listing, $data['email'], $data['message'], $settings['locale']);
                    $this->addFlash('success', $translations->trans('contact.sent', domain: 'classifieds', locale: $settings['locale']));

                    return null === $mount
                        ? $this->redirectToRoute('cms89_classifieds_contact', ['id' => $id], Response::HTTP_SEE_OTHER)
                        : $this->redirectToRoute('cms89_classifieds_page_contact', ['pageSlug' => $mount->page->slug, 'id' => $id], Response::HTTP_SEE_OTHER);
                } catch (TransportExceptionInterface) {
                    $status = Response::HTTP_SERVICE_UNAVAILABLE;
                    $form->addError(new FormError($translations->trans('contact.failed', domain: 'classifieds', locale: $settings['locale'])));
                }
            }
        }

        $view = $this->pages->present($mount, '@Cms89Classifieds/contact.html.twig', [
            'board' => $settings, 'listing' => $listing, 'contact' => $form->createView(),
        ]);

        return $this->render($view->template, $view->parameters, new Response(status: $status, headers: ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']));
    }

    #[Route('/classifieds/{id}/photo/{key}', name: 'photo', requirements: ['id' => '[a-f0-9]{32}', 'key' => '[a-f0-9]{32}'], methods: ['GET'])]
    public function photo(
        string $id,
        string $key,
        BoardView $board,
        ListingRepository $listings,
        CurrentIdentity $identity,
        PhotoStorage $storage,
    ): BinaryFileResponse {
        $admin = $this->isGranted('ROLE_ADMIN');
        if (!$admin) {
            $board->settings();
        }
        $listing = $listings->find($id);
        if (null === $listing || !in_array($key, $listing->getPhotos(), true)
            || (!$listing->isPublished(new \DateTimeImmutable()) && $listing->getOwnerId() !== $identity->id() && !$admin)
            || !is_file($path = $storage->path($key))) {
            throw $this->createNotFoundException();
        }

        return new BinaryFileResponse($path, headers: [
            'Cache-Control' => 'private, no-store', 'Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff',
        ], public: false);
    }
}
