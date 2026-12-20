<?php

namespace App\Form;

use App\Entity\Lead;
use App\Entity\Task;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex. Relancer le prospect'],
            ])
            ->add('dueAt', DateTimeType::class, [
                'label' => 'Échéance',
                'widget' => 'single_text',
                'html5' => true,
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'À faire' => 'TODO',
                    'Terminée' => 'DONE',
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('lead', EntityType::class, [
                'label' => 'Prospect',
                'class' => Lead::class,
                'choice_label' => static fn (Lead $lead): string => sprintf(
                    '%s %s%s',
                    $lead->getFirstName(),
                    $lead->getLastName(),
                    $lead->getCompany() ? ' — ' . $lead->getCompany() : '',
                ),
                'placeholder' => '— Aucun —',
                'required' => false,
                'attr' => ['class' => 'form-select'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Task::class,
        ]);
    }
}
