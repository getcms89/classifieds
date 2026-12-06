<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

final class DecisionType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('version', HiddenType::class, [
            'data' => (string) $options['version'], 'constraints' => [new Assert\Regex('/\A[1-9][0-9]{0,8}\z/')],
        ]);
        foreach ($options['actions'] as $action) {
            $builder->add($action, SubmitType::class, [
                'label' => $this->translator->trans('action.'.$action, domain: 'classifieds', locale: $options['language']),
                'attr' => ['class' => 'published' === $action ? 'button' : 'button button-secondary'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['version', 'actions', 'language']);
        $resolver->setDefaults(['translation_domain' => false]);
    }

    public function getBlockPrefix(): string
    {
        return 'classifieds_decision';
    }
}
