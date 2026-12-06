<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

final class SettingsType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translations)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $label = fn (string $key): string => $this->translations->trans('admin.'.$key, domain: 'classifieds', locale: $options['language']);
        $builder
            ->add('title', TextType::class, ['label' => $label('board_title'), 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 120)]])
            ->add('intro', TextareaType::class, ['label' => $label('intro'), 'required' => false, 'empty_data' => '', 'constraints' => [new Assert\Length(max: 500)]])
            ->add('lifetime', IntegerType::class, ['label' => $label('lifetime'), 'help' => $label('lifetime_help'), 'attr' => ['min' => 1, 'max' => 365], 'constraints' => [new Assert\NotBlank(), new Assert\Range(min: 1, max: 365)]])
            ->add('currency', ChoiceType::class, ['label' => $label('currency'), 'help' => $label('currency_help'), 'choices' => array_combine($codes = ['EUR', 'USD', 'GBP', 'CAD', 'CHF'], $codes)])
            ->add('locale', ChoiceType::class, ['label' => $label('language'), 'choices' => ['English' => 'en', 'Français' => 'fr']])
            ->add('version', HiddenType::class, [
                'mapped' => false, 'data' => (string) $options['version'],
                'constraints' => [new Assert\Regex('/\A[0-9]{1,9}\z/')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['language' => 'en', 'translation_domain' => false])->setAllowedTypes('language', 'string')->setRequired('version')->setAllowedTypes('version', 'int');
    }

    public function getBlockPrefix(): string
    {
        return 'classifieds_settings';
    }
}
