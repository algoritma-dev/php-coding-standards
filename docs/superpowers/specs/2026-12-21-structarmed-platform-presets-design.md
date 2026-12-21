# StructArmed: preset per piattaforma — design

Data: 2026-12-21. Stato: bozza, in attesa di approvazione.

## Intento

`algoritma/php-coding-standards` genera oggi la config di PHP-CS-Fixer, PHPStan e Rector, con regole base e punti di personalizzazione nel progetto (`$additionalRules`, `ArrayRulesProvider`). Vogliamo aggiungere [StructArmed](https://boundwize.github.io/structarmed/) come quarto tool, per far rispettare l'**architettura** del codice: dipendenze tra layer, stile, e soprattutto **in quale namespace/cartella sta ogni tipo di componente**.

Ogni piattaforma (Symfony, Laravel, OroCommerce, Akeneo, Magento, Shopware) ha convenzioni sue. Il pacchetto le codifica come regole base. Il progetto parte da quelle e le personalizza, senza forkare nulla.

## Obiettivi

1. Un preset per piattaforma: `SymfonyPreset`, `LaravelPreset`, `OroCommercePreset`, `AkeneoPreset`, `MagentoPreset`, `ShopwarePreset`. Più un preset `Generic` per i progetti senza piattaforma rilevata.
2. Ogni preset applica sempre gli stessi preset condivisi di StructArmed: PSR4, PER, YAGNI, CODEQUALITY, STABILITY, SOLID, KISS. Inoltre definisce i layer della piattaforma e le dipendenze consentite tra layer (`ruleset`).
3. Ogni preset contiene una **tabella dei componenti**. Ogni riga dice: nome del componente, come lo si riconosce, namespace in cui deve stare. Esempi: controller, entity, repository, command, event subscriber, form type, block, plugin, module.
4. Il progetto personalizza con l'API di StructArmed: `skipRule()`, `skip()`, `replaceRule()`, `layer()`, e può aggiungere righe alla tabella.
5. Il plugin Composer rileva la piattaforma dai pacchetti installati e scrive `structarmed.php`. Comando manuale: `algoritma-structarmed-create-config`.

## Non-obiettivi

- Nessun tool nuovo oltre a StructArmed. Nessun parser o analizzatore nostro.
- Nessuna correzione automatica (`--fix`) delle posizioni delle classi.
- Nessuna config condivisa tra più repository oltre al pacchetto stesso.
- Il preset `DDD` e `MVC` di StructArmed non sono inclusi: non rientrano nell'elenco richiesto.

## Anti-obiettivi

- Un preset che segnala falsi positivi in massa su un progetto della piattaforma, senza un modo semplice di spegnerli. Ogni regola deve avere una costante pubblica per la chiave.
- Rompere i progetti PHP 8.1, che il pacchetto supporta oggi. StructArmed è opzionale.
- Una config generata che il progetto non può più modificare o rigenerare senza perdere le sue modifiche.

## Vincoli

- StructArmed richiede PHP `^8.2`. Il pacchetto supporta `>=8.1`. CI gira su 8.1–8.5 e `composer.json` fissa `config.platform.php` a `8.1.0`.
- StructArmed è alla versione 0.24: l'API può cambiare. Dipende da `nikic/php-parser ^5.10`.
- StructArmed non ha una regola "la classe X deve stare nel path/namespace Y". Le più vicine sono `NamingConventionRule(classNamePattern, mustBeInLayer)` (per nome) e `Psr4NamespaceRule` (namespace coerente col path PSR-4).
- Ho letto le docs di StructArmed solo in parte. Le tabelle chiavi di YAGNI, CODEQUALITY e STABILITY vengono da un riassunto, non dal testo originale.

## Approcci considerati

- **A. Solo regole built-in.** Layer per path e `NamingConventionRule` sul nome. Nessun codice nuovo. Copre solo le classi con un suffisso nel nome: entity, value object e subscriber senza suffisso restano fuori.
- **B. Built-in più una regola custom `MustResideInRule`. Scelto.** La regola riconosce il componente per nome, per antenato/interfaccia (`AncestorMatcher`) o per attributo (`AttributeMatcher`), e ne controlla il namespace con una regex. Copre entity (`#[ORM\Entity]`), controller Magento (`implements ActionInterface`) e simili. Costa una classe da mantenere, esposta all'API `RuleInterface` ancora instabile.
- **C. Controllo cartelle esterno a StructArmed.** Scartato: duplica quello che StructArmed già sa fare.

Scelta di Raffaele: B, con il **namespace** come criterio di posizione e non il path. Motivo: `Psr4NamespaceRule` lega già namespace e cartella, e il namespace non cambia tra `app/code`, `vendor` e `custom/plugins`.

## Design

### Componenti

```
src/StructArmed/
  Component.php                  value object: name, matcher, namespacePattern
  Matcher/                       NameMatcher, AncestorMatcher, AttributeMatcher (descrittori dati, non classi di StructArmed)
  Rule/MustResideInRule.php      implements Boundwize\StructArmed\Rule\RuleInterface
  Preset/AbstractPlatformPreset.php
  Preset/{Symfony,Laravel,OroCommerce,Akeneo,Magento,Shopware,Generic}Preset.php
  Detector/PlatformDetector.php  pacchetti installati -> classe del preset
  Writer/StructArmedConfigWriter.php
  Command/CreateStructArmedConfigCommand.php
```

### `Component`

Una riga della tabella:

| campo | significato |
|---|---|
| `name` | per esempio `Controller` |
| `matcher` | come si riconosce una classe del componente: regex sul nome completo, antenato/interfaccia, attributo |
| `namespacePattern` | regex sul namespace in cui deve stare, per esempio `/\\Controller\\/` |

### `MustResideInRule`

- `appliesTo(ClassNode)`: la classe corrisponde al matcher del componente.
- `evaluate(ClassNode)`: se il nome completo non corrisponde a `namespacePattern`, restituisce una violazione con messaggio "`<Classe>` è un `<Componente>`: deve stare in `<namespace atteso>`".
- Il matcher per nome usa lo stesso criterio di `NamingConventionRule`.

### `AbstractPlatformPreset::apply(Architecture)`

1. Applica i sette preset condivisi, passando `sourcePaths` della piattaforma.
2. Registra i layer della piattaforma con `layer()` / `layerPattern()` e le dipendenze consentite con `ruleset()`.
3. Per ogni `Component` registra `MustResideInRule` con chiave `<piattaforma>.<componente>.must_reside_in_namespace`. Ogni chiave è una costante pubblica sul preset.
4. Le tabelle sono dati in `components()` di ogni preset. Le sottoclassi le sovrascrivono.

### Rilevamento piattaforma

Ordine, dal più specifico: Oro (`oro/commerce`), Akeneo (`akeneo/pim-community-dev`), Shopware (`shopware/core`), Magento (`magento/framework` o file `bin/magento`, come già fa `RectorConfigWriter`), Laravel (`laravel/framework`), Symfony (`symfony/framework-bundle`), altrimenti `Generic`. Oro e Akeneo sono costruiti su Symfony, quindi vanno controllati prima.

### Config generata

```php
<?php
// structarmed.php — il progetto può modificarlo.
use Algoritma\CodingStandards\StructArmed\Preset\SymfonyPreset;
use Boundwize\StructArmed\Architecture;

return Architecture::define()
    ->withPreset(new SymfonyPreset())
    // Personalizzazioni del progetto:
    // ->skipRule(SymfonyPreset::ENTITY_MUST_RESIDE_IN_NAMESPACE)
    // ->skip(['src/Legacy/'])
    // ->replaceRule(SymfonyPreset::..., new ...)
;
```

Il writer non sovrascrive un `structarmed.php` esistente, come fanno già gli altri writer.

### Integrazione nel plugin

- `CommandProvider` registra `algoritma-structarmed-create-config` (opzione `--no-dev`, come gli altri).
- `Installer::installCommands()` chiama `createStructArmedConfig()` solo se StructArmed è installato (`InstalledVersions`) e PHP è `>=8.2`. Altrimenti stampa un suggerimento: `composer require --dev boundwize/structarmed`.
- Script Composer aggiunto: `"structarmed": "structarmed analyse"`.
- Il pacchetto dichiara StructArmed in `suggest`, non in `require`.

### Tabelle dei componenti

Sono il contenuto principale e vanno rivedute dal team. La bozza per ogni piattaforma parte dalle convenzioni ufficiali. Esempio, Symfony (provvisorio):

| Componente | Riconoscimento | Namespace |
|---|---|---|
| Controller | estende `AbstractController` | `\Controller\` |
| Entity | attributo `ORM\Entity` | `\Entity\` |
| Repository | estende `ServiceEntityRepository` | `\Repository\` |
| Command | attributo `AsCommand` | `\Command\` |
| EventSubscriber | implementa `EventSubscriberInterface` | `\EventSubscriber\` |
| MessageHandler | attributo `AsMessageHandler` | `\MessageHandler\` |
| Form type | estende `AbstractType` | `\Form\` |

Le altre cinque piattaforme seguono lo stesso schema.

## Test

- `MustResideInRule`: classe nel namespace giusto, nel namespace sbagliato, che non corrisponde al matcher; ognuno dei tre tipi di matcher.
- Ogni preset: `apply()` registra i sette preset condivisi, un layer e una regola per ogni riga della tabella; le chiavi sono quelle delle costanti.
- Test come `RectorSetsProviderTest`: ogni costante di chiave dei preset condivisi usata da noi (`SolidPreset::CLASS_MUST_BE_FINAL`, ecc.) deve esistere nella versione di StructArmed installata. Segnala quando una versione nuova rimuove una chiave.
- `PlatformDetector`: un caso per piattaforma, e l'ordine (Oro prima di Symfony).
- Writer e comando: file scritto, file esistente non sovrascritto, come per gli altri writer.
- Test saltati su PHP < 8.2 (`#[RequiresPhp('>=8.2')]`).

## Rischi aperti

- **PHP 8.1 in CI e in `composer.json`.** `require-dev: boundwize/structarmed` non si risolve con `config.platform.php = 8.1.0`, e CI esegue `composer install` anche su 8.1. Da risolvere nel piano (per esempio job CI separato per 8.2+, oppure rimuovere il pin).
- **API instabile (0.x).** Il test sulle costanti e un vincolo di versione stretto in `suggest` limitano il danno.
- **Preset PSR4 su Magento, Oro, Shopware.** Il preset legge i path PSR-4 di `composer.json`. Moduli e plugin fuori dal `src/` principale vanno aggiunti a `sourcePaths`.
- **Falsi positivi dei preset condivisi** (SOLID, KISS, YAGNI) su codice di piattaforma. Soglie di default, personalizzabili dal progetto.

## Scelte aggiuntive (mie, dopo la lettura del revisore)

Marcate come mie scelte: Raffaele le può cambiare.

1. **Spike per primo.** Il primo passo del piano verifica su StructArmed 0.24 che un preset possa registrare una `RuleInterface` custom, che `skipRule()` e `replaceRule()` funzionino sulle sue chiavi, e che `ClassNode` esponga nome, antenati, interfacce e attributi. Se manca qualcosa, il ripiego è l'approccio A (solo `NamingConventionRule`, per nome) e lo segnaliamo a Raffaele prima di proseguire.
2. **`sourcePaths`.** Si ricavano dal PSR-4 di `composer.json` (stessa fonte di `AutoloadPathProvider`), uniti ai path fissi della piattaforma: `app/code` per Magento, `custom/plugins` per Shopware, `src/` per Oro e Akeneo. Il costruttore di ogni preset accetta `sourcePaths` extra: `new MagentoPreset(sourcePaths: ['app/code/'])`.
3. **Matcher per antenato.** Le docs dicono che `AncestorMatcher` segue la catena completa tra le classi analizzate, mentre i genitori fuori dai path analizzati (vendor) sono noti solo per nome. Quindi le righe usano il genitore vendor diretto (`ServiceEntityRepository`, `AbstractController`): un controller che estende una base del progetto, a sua volta figlia di `AbstractController`, viene riconosciuto. Da confermare nello spike.
4. **Aggiungere righe.** Il costruttore di ogni preset accetta `components: [new Component(...)]`. Una riga con lo stesso nome di una della piattaforma la sostituisce. Per spegnere una riga basta `skipRule()` con la sua costante; non serve altra API.
5. **`GenericPreset`.** Contiene solo i sette preset condivisi con i path PSR-4 di `composer.json`: niente layer, componenti o `ruleset`. Il plugin scrive `structarmed.php` solo se StructArmed è installato; senza piattaforma rilevata usa `GenericPreset`.

## Stato di rilascio (scelta di Raffaele)

I preset per piattaforma escono **sperimentali**. Le tabelle dei componenti sono bozze basate sulle convenzioni ufficiali, non validate su progetti reali. Conseguenze:

- Nessuna fixture o progetto di esempio per piattaforma, nessuna fase di analisi dei falsi positivi prima del rilascio. La copertura è fatta di test unitari (regola, preset, rilevamento, writer).
- Il README e la docblock di ogni preset dichiarano lo stato sperimentale e dicono come spegnere una regola (`skipRule()`).
- Le tabelle si correggono con le segnalazioni dei progetti che le usano.

## Lasciato al builder

- Contenuto esatto delle tabelle dei componenti e dei layer, partendo dalle convenzioni ufficiali di ogni piattaforma, poi rivisto dal team.
- Firma esatta di `RuleInterface`, `ClassNode` e `PresetInterface`: da leggere nel pacchetto installato, non nelle docs.
- Soglie di default dei preset SOLID e KISS.
- Struttura dei file di test e nomi dei messaggi di violazione.
