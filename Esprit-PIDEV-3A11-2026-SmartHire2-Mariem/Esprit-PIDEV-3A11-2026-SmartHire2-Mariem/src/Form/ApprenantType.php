<?php

namespace App\Form;

use App\Entity\Apprenant;
use App\Entity\Formation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ApprenantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, [
                'required' => true,
                'attr' => [
                    'pattern' => "^[A-Za-zÀ-ÿ\\s'-]+$",
                    'title' => 'Le nom doit contenir uniquement des lettres.',
                    'data-error-required' => 'Veuillez remplir le nom.',
                    'data-error-pattern' => 'Le nom doit contenir uniquement des lettres.',
                ],
            ])
            ->add('prenom', null, [
                'required' => true,
                'attr' => [
                    'pattern' => "^[A-Za-zÀ-ÿ\\s'-]+$",
                    'title' => 'Le prénom doit contenir uniquement des lettres.',
                    'data-error-required' => 'Veuillez remplir le prénom.',
                    'data-error-pattern' => 'Le prénom doit contenir uniquement des lettres.',
                ],
            ])
            ->add('email', null, [
                'required' => true,
                'attr' => [
                    'data-error-required' => 'Veuillez remplir l\'email.',
                    'data-error-type' => 'Email invalide.',
                ],
            ])
            ->add('statut', ChoiceType::class, [
                'required' => true,
                'placeholder' => 'Choisir un statut',
                'choices' => [
                    'A VENIR' => 'A VENIR',
                    'EN COURS' => 'EN COURS',
                    'TERMINE' => 'TERMINE',
                ],
            ])
            ->add('dateDebut', DateType::class, [
                'widget' => 'single_text',
                'required' => true,
                'attr' => [
                    'data-error-required' => 'Veuillez choisir la date de début.',
                ],
            ])
            ->add('dateFin', DateType::class, [
                'widget' => 'single_text',
                'required' => true,
                'attr' => [
                    'data-error-required' => 'Veuillez choisir la date de fin.',
                ],
            ])
            ->add('formation', EntityType::class, [
                'class' => Formation::class,
                'choice_label' => 'titre',
                'placeholder' => 'Choisir une formation',
                'required' => true,
            ]);

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
            $apprenant = $event->getData();
            if (!$apprenant instanceof Apprenant) {
                return;
            }

            if ($apprenant->getStatut() === 'ACTIF') {
                $apprenant->setStatut('A VENIR');
            }
        });
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr']['novalidate'] = 'novalidate';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Apprenant::class,
        ]);
    }
}
