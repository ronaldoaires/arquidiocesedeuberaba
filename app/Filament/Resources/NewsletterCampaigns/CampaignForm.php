<?php

namespace App\Filament\Resources\NewsletterCampaigns;

use App\Filament\Support\PreservingRichEditor;
use App\Models\NewsletterSubscriber;
use App\Services\Newsletter\CampaignAttachments;
use App\Services\Newsletter\CampaignCatalog;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mensagem')->columnSpanFull()->schema([
                TextInput::make('subject')->label('Assunto')->required()->maxLength(255),
                PreservingRichEditor::make('body_html')->label('Corpo da mensagem')->required()
                    ->toolbarButtons([['bold', 'italic', 'underline'], ['bulletList', 'orderedList'], ['link'], ['undo', 'redo']]),
            ]),
            Section::make('Conteúdos e anexos')->columnSpanFull()->schema([
                ViewField::make('content_keys')->label('Conteúdos selecionados')->default([])
                    ->formatStateUsing(fn (?array $state): array => $state ?? [])
                    ->view('filament.forms.components.newsletter-content')->rules([
                        'array',
                        fn () => function (string $attribute, mixed $value, Closure $fail): void {
                            if (! is_array($value) || app(CampaignCatalog::class)->resolve($value)->count() !== count($value)) {
                                $fail('Revise a seleção e remova os conteúdos duplicados ou indisponíveis.');
                            }
                        },
                    ]),
                FileUpload::make('attachments')->label('Anexos')->multiple()->disk('local')->visibility('private')
                    ->directory(CampaignAttachments::DIRECTORY)->preventFilePathTampering()
                    ->storeFileNamesIn('attachment_names')->previewable(false)
                    ->acceptedFileTypes(['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/png'])
                    ->maxFiles(3)->maxSize(5120)->helperText('Até 3 arquivos PDF, DOCX, JPG ou PNG, de até 5 MB cada.'),
            ]),
            Section::make('Destinatários')->columnSpanFull()->schema([
                Select::make('recipient_ids')->label('Enviar somente para')->multiple()->searchable()
                    ->searchPrompt('Busque por nome ou e-mail')
                    ->getSearchResultsUsing(fn (string $search): array => NewsletterSubscriber::query()
                        ->where('status', NewsletterSubscriber::ACTIVE)->whereNotNull('verified_at')
                        ->where(fn ($query) => $query->where('email', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'))
                        ->orderBy('email')->limit(50)->get(['id', 'name', 'email'])
                        ->mapWithKeys(fn (NewsletterSubscriber $subscriber): array => [$subscriber->id => self::recipientLabel($subscriber)])->all())
                    ->getOptionLabelsUsing(fn (array $values): array => NewsletterSubscriber::query()->whereKey($values)
                        ->get(['id', 'name', 'email'])
                        ->mapWithKeys(fn (NewsletterSubscriber $subscriber): array => [$subscriber->id => self::recipientLabel($subscriber)])->all())
                    ->default([])->formatStateUsing(fn (?array $state): array => $state ?? [])
                    ->helperText('Deixe vazio para enviar a todos os inscritos ativos com e-mail confirmado.')
                    ->rules(['array', fn () => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_array($value) || ! collect($value)->every(fn ($id): bool => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false)
                            || count($value) !== count(array_unique($value))
                            || NewsletterSubscriber::query()->whereKey($value)->where('status', NewsletterSubscriber::ACTIVE)->whereNotNull('verified_at')->count() !== count($value)) {
                            $fail('Selecione apenas inscritos ativos com e-mail confirmado.');
                        }
                    }]),
            ]),
        ]);
    }

    private static function recipientLabel(NewsletterSubscriber $subscriber): string
    {
        return filled($subscriber->name) ? $subscriber->name.' — '.$subscriber->email : $subscriber->email;
    }
}
