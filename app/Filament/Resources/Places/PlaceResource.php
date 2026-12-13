<?php

namespace App\Filament\Resources\Places;

use App\Filament\Resources\Places\Pages\ManagePlaces;
use App\Models\Place;
use App\Support\Geocoder;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlaceResource extends Resource
{
    protected static ?string $model = Place::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $modelLabel = 'lieu';

    protected static ?string $pluralModelLabel = 'lieux';

    protected static ?string $slug = 'lieux';

    protected static ?int $navigationSort = 2;

    /** Champs d'un lieu, réutilisés pour la création rapide depuis un événement. */
    public static function formFields(): array
    {
        return [
            TextInput::make('name')->label('Nom affiché')->placeholder('Église Saint-Étienne')->required()->maxLength(190),
            TextInput::make('address')->label('Adresse')->placeholder('32 rue Vernier')->maxLength(190)
                ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::locate($get, $set)),
            Grid::make(2)->schema([
                TextInput::make('postal_code')->label('Code postal')->maxLength(10)
                    ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::locate($get, $set)),
                TextInput::make('city')->label('Commune')->required()->maxLength(120)
                    ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::locate($get, $set)),
                TextInput::make('latitude')->label('Latitude')->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('longitude')->label('Longitude')->numeric()->minValue(-180)->maxValue(180),
            ]),
            // Carte : le repère suit les coordonnées ; le déplacer (ou cliquer sur la carte) les corrige.
            ViewField::make('map')->hiddenLabel()->view('filament.forms.place-map')->dehydrated(false),
            Text::make('Le point GPS est recherché à partir de l\'adresse. S\'il est mal placé, déplacez le repère sur la carte (ou cliquez à l\'endroit voulu).'),
        ];
    }

    /** Adresse saisie : point GPS recherché aussitôt, pour l'afficher sur la carte (et le corriger au besoin). */
    private static function locate(Get $get, Set $set): void
    {
        if (blank($get('city'))) {
            return;
        }
        $place = new Place(['address' => $get('address'), 'postal_code' => $get('postal_code'), 'city' => $get('city')]);
        if ($point = Geocoder::locate($place->fullAddress(), $place->postal_code)) {
            [$latitude, $longitude] = $point;
            $set('latitude', round($latitude, 6));
            $set('longitude', round($longitude, 6));
        }
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::formFields())->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('city')->label('Commune')->searchable()->sortable(),
                TextColumn::make('address')->label('Adresse')->toggleable(),
                TextColumn::make('events_count')->label('Événements')->counts('events')->sortable(),
                TextColumn::make('latitude')->label('GPS')->formatStateUsing(fn (Place $record) => $record->hasCoordinates() ? 'Oui' : 'Non')
                    ->badge()->color(fn (Place $record) => $record->hasCoordinates() ? 'success' : 'warning'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlaces::route('/')];
    }
}
