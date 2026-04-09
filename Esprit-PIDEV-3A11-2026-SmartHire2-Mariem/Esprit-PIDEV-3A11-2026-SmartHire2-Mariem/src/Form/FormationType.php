<?php

namespace App\Form;

use App\Entity\Formation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', null, ['required' => true])
            ->add('description', null, ['required' => true])
            ->add('duree', TextType::class, [
                'required' => true,
                'attr' => [
                    'data-error-required' => 'Veuillez remplir la durée.',
                    'data-error-pattern' => 'La durée contient uniquement des chiffres.',
                ],
            ])
            ->add('niveau', EnumType::class, [
                'class' => \App\Enum\NiveauFormation::class,
                'choice_label' => fn ($choice) => $choice->value,
                'placeholder' => 'Choisir un niveau',
                'required' => true,
            ])
            ->add('categorie', EnumType::class, [
                'class' => \App\Enum\CategorieFormation::class,
                'choice_label' => fn ($choice) => $choice->value,
                'placeholder' => 'Choisir une catégorie',
                'required' => true,
            ])
            ->add('certification', null, [
                'required' => false,
            ]);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr']['novalidate'] = 'novalidate';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Formation::class,
        ]);
    }
}
