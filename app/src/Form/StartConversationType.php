<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\StartConversationDto;
use App\Entity\OllamaModel;
use App\Repository\OllamaModelRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class StartConversationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
                'attr' => [
                    'placeholder' => 'Example: Story ideas for chapter 2',
                ],
            ])
            ->add('model', EntityType::class, [
                'class' => OllamaModel::class,
                'label' => 'Model',
                'placeholder' => 'Choose a model',
                'choice_label' => 'label',
                'query_builder' => static fn (OllamaModelRepository $repository) => $repository->createQueryBuilder('m')
                    ->andWhere('m.enabled = :enabled')
                    ->setParameter('enabled', true)
                    ->orderBy('m.label', 'ASC'),
            ])
            ->add('prompt', TextareaType::class, [
                'label' => 'First prompt',
                'attr' => [
                    'rows' => 10,
                    'placeholder' => 'Write the first prompt of the conversation...',
                ],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Create conversation',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => StartConversationDto::class,
        ]);
    }
}
