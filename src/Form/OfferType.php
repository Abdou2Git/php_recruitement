<?php

namespace App\Form;

use App\Entity\Offer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class OfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Job Title',
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a job title']),
                    new Length([
                        'min' => 3,
                        'max' => 255,
                        'minMessage' => 'The title must be at least {{ limit }} characters',
                        'maxMessage' => 'The title cannot be longer than {{ limit }} characters',
                    ]),
                ],
                'attr' => ['class' => 'form-control', 'placeholder' => 'e.g. Senior PHP Developer'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Job Description',
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a job description']),
                    new Length([
                        'min' => 10,
                        'minMessage' => 'The description must be at least {{ limit }} characters',
                    ]),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 6,
                    'placeholder' => 'Describe the job responsibilities, requirements, and qualifications...',
                ],
            ])
            ->add('company', TextType::class, [
                'label' => 'Company Name',
                'constraints' => [
                    new NotBlank(['message' => 'Please enter the company name']),
                ],
                'attr' => ['class' => 'form-control', 'placeholder' => 'e.g. Tech Solutions Inc.'],
            ])
            ->add('location', TextType::class, [
                'label' => 'Location',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'e.g. Paris, France or Remote'],
            ])
            ->add('salary', TextType::class, [
                'label' => 'Salary Range',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'e.g. 45K-60K EUR/year'],
            ])
            ->add('contractType', ChoiceType::class, [
                'label' => 'Contract Type',
                'choices' => [
                    'Full-time' => 'full-time',
                    'Part-time' => 'part-time',
                    'Contract' => 'contract',
                    'Internship' => 'internship',
                    'Freelance' => 'freelance',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select a contract type']),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => [
                    'Active' => 'active',
                    'Closed' => 'closed',
                    'Draft' => 'draft',
                ],
                'attr' => ['class' => 'form-select'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offer::class,
        ]);
    }
}
