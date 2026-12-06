<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use App\Content\Contracts\BlockPages;
use App\Plugins\Contracts\PluginConflict;
use App\Plugins\Contracts\PluginListContext;
use App\Plugins\Contracts\PluginManager;
use App\Shared\Error\UserFacingError;
use App\Site\Contracts\SiteIdentityProvider;
use Cms89\Classifieds\Application\ListingWorkflow;
use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Classifieds\Domain\ListingStatus;
use Cms89\Classifieds\Infrastructure\ClassifiedsBlock;
use Cms89\Classifieds\Infrastructure\ListingRepository;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/plugins/classifieds')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    private const array PRIVATE_HEADERS = ['Cache-Control' => 'private, no-store'];

    public function __construct(
        private readonly PluginListContext $list,
        private readonly TranslatorInterface $translations,
        private readonly SiteIdentityProvider $site,
    ) {
    }

    #[Route('', name: 'admin_classifieds', alias: 'cms89_classifieds_admin', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PluginManager $plugins,
        ListingRepository $listings,
        BlockPages $pages,
        #[MapQueryString] AdminQuery $query = new AdminQuery(),
    ): Response {
        $plugin = $plugins->get(ClassifiedsPlugin::ID);
        $form = $this->createForm(SettingsType::class, $plugin->settings, ['version' => $plugin->version, 'language' => $plugin->settings['locale']])->handleRequest($request);
        $code = Response::HTTP_OK;
        if ($form->isSubmitted()) {
            $code = Response::HTTP_UNPROCESSABLE_ENTITY;
            if ($form->isValid()) {
                try {
                    $plugins->configure(ClassifiedsPlugin::ID, (int) $form->get('version')->getData(), $form->getData());
                    $this->addFlash('success', $this->translations->trans('admin.settings_saved', domain: 'classifieds', locale: $form->getData()['locale']));

                    return $this->redirectToRoute('admin_classifieds', $this->list->parameters(), status: Response::HTTP_SEE_OTHER);
                } catch (PluginConflict $error) {
                    $code = Response::HTTP_CONFLICT;
                    $form->addError(new FormError($error->getMessage()));
                } catch (UserFacingError $error) {
                    $form->addError(new FormError($error->getMessage()));
                }
            }
        }
        $now = new \DateTimeImmutable();
        $list = $listings->moderation($now, $query->listingStatus(), $query->page, $query->classifiedsSearch, 'expired' === $query->status);
        $counts = $listings->moderationCounts($now, $query->classifiedsSearch);
        $statusOrder = [ListingStatus::Pending->value, ListingStatus::Published->value, 'expired', ListingStatus::Rejected->value, ListingStatus::Withdrawn->value, 'all'];
        $statusFilters = array_map(fn (string $status): array => [
            'id' => $status,
            'count' => 'all' === $status ? array_sum($counts) : ($counts[$status] ?? 0),
            'url' => $this->generateUrl('admin_classifieds', $query->parameters(status: $status, page: 1) + $this->list->parameters()),
        ], $statusOrder);

        return $this->render('@Cms89Classifieds/admin/index.html.twig', [
            'board' => $plugin->settings, 'plugin' => $plugin, 'plugin_context' => $this->list->parameters(), 'settings' => $form->createView(), 'listings' => $list['items'], 'now' => $now,
            'placements' => $pages->placements(ClassifiedsBlock::NAME),
            'status_filters' => $statusFilters, 'query' => $query, 'queue_context' => $query->parameters() + $this->list->parameters(),
            'page' => $query->page, 'selected' => $query->status, 'pending' => $listings->pendingCount($now),
            'previous' => $query->page > 1 ? $this->generateUrl('admin_classifieds', $query->parameters(page: $query->page - 1) + $this->list->parameters()) : null,
            'next' => $list['total'] > $query->page * ListingRepository::PAGE_SIZE ? $this->generateUrl('admin_classifieds', $query->parameters(page: $query->page + 1) + $this->list->parameters()) : null,
            'timezone' => $this->site->get()['timezone'] ?? 'UTC',
        ], new Response(status: $code, headers: self::PRIVATE_HEADERS));
    }

    #[Route('/{id}', name: 'admin_classifieds_review', alias: 'cms89_classifieds_review', requirements: ['id' => '[a-f0-9]{32}'], methods: ['GET', 'POST'])]
    public function review(
        string $id,
        Request $request,
        PluginManager $plugins,
        ListingRepository $listings,
        ListingWorkflow $workflow,
        #[MapQueryString] AdminQuery $query = new AdminQuery(),
    ): Response {
        $listing = $listings->find($id) ?? throw $this->createNotFoundException();
        $plugin = $plugins->get(ClassifiedsPlugin::ID);
        $settings = $plugin->settings;
        $now = new \DateTimeImmutable();
        $actions = $listing->isEditable($now) ? match ($listing->getStatus()) {
            ListingStatus::Pending => ['published', 'rejected', 'withdrawn'],
            ListingStatus::Published => ['withdrawn'],
            default => [],
        } : [];
        $form = $this->createForm(DecisionType::class, options: [
            'version' => $listing->getVersion(), 'actions' => $actions, 'language' => $settings['locale'],
            'csrf_token_id' => 'classifieds_review_'.$id,
        ])->handleRequest($request);
        $status = Response::HTTP_OK;
        if ($request->isMethod('POST')) {
            $status = Response::HTTP_UNPROCESSABLE_ENTITY;
            $action = $form instanceof Form ? $form->getClickedButton()?->getName() : null;
            if ($form->isSubmitted() && $form->isValid() && in_array($action, $actions, true)) {
                try {
                    $workflow->moderate($listing, ListingStatus::from($action), (int) $form->get('version')->getData(), $now, $settings['lifetime']);
                    $this->addFlash('success', $this->translations->trans('admin.decision_saved', domain: 'classifieds', locale: $settings['locale']));

                    return $this->redirectToRoute('admin_classifieds', $query->parameters() + $this->list->parameters(), status: Response::HTTP_SEE_OTHER);
                } catch (UserFacingError|OptimisticLockException) {
                    $status = Response::HTTP_CONFLICT;
                    $form->addError(new FormError('The listing changed. Reload before reviewing it again.'));
                }
            }
        }

        return $this->render('@Cms89Classifieds/admin/review.html.twig', [
            'board' => $settings, 'listing' => $listing, 'decision' => $form->createView(), 'now' => $now, 'actions' => $actions,
            'plugin' => $plugin, 'plugin_context' => $this->list->parameters(),
            'queue_context' => $query->parameters() + $this->list->parameters(),
            'timezone' => $this->site->get()['timezone'] ?? 'UTC',
        ], new Response(status: $status, headers: self::PRIVATE_HEADERS));
    }
}
