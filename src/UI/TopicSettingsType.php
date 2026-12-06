<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

final class TopicSettingsType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translations)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $label = fn (string $key): string => $this->translations->trans('topics.'.$key, domain: 'classifieds', locale: $options['language']);
        $builder->add('label', TextType::class, [
            'label' => $label('name'), 'attr' => ['maxlength' => 80], 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 80)],
        ])->add('description', TextareaType::class, [
            'label' => $label('description'), 'help' => $label('description_help'), 'required' => false, 'empty_data' => '',
            'attr' => ['maxlength' => 320, 'rows' => 3], 'constraints' => [new Assert\Length(max: 320)],
        ])->add('active', CheckboxType::class, [
            'label' => $label('active'), 'help' => $label('active_help'), 'required' => false,
        ]);
        if (null !== $options['version']) {
            $builder->add('version', HiddenType::class, [
                'mapped' => false, 'data' => (string) $options['version'],
                'constraints' => [new Assert\NotBlank(), new Assert\Regex('/\A[1-9][0-9]{0,8}\z/')],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('language')->setAllowedTypes('language', 'string');
        $resolver->setDefaults(['translation_domain' => false, 'version' => null]);
        $resolver->setAllowedTypes('version', ['null', 'int']);
    }
}
