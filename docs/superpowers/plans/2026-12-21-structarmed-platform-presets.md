# StructArmed platform presets — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Generare `structarmed.php` con un preset per piattaforma (Symfony, Laravel, OroCommerce, Akeneo, Magento, Shopware, Generic) che applica sette preset condivisi di StructArmed più layer e regole di posizione dei componenti per namespace, personalizzabile dal progetto.

**Architecture:** Ogni preset estende `AbstractPlatformPreset` (implementa `Boundwize\StructArmed\Preset\PresetInterface`), applica i preset condivisi, registra layer e `ruleset`, e una `MustResideInRule` per ogni `Component` della sua tabella. Un `PlatformDetector` sceglie il preset dai pacchetti installati; un writer e un comando (stesso schema di Rector/PHPStan) scrivono `structarmed.php`.

**Tech Stack:** PHP 8.1+ (codice StructArmed solo con 8.2+), `boundwize/structarmed` ^0.24, PHPUnit 10.5–12 con Prophecy, Composer plugin API.

**Spec:** `docs/superpowers/specs/2026-12-21-structarmed-platform-presets-design.md`

## Global Constraints

- StructArmed richiede PHP `^8.2`; il pacchetto resta `php >=8.1`. StructArmed va in `suggest`, mai in `require`.
- `config.platform.php` in `composer.json` resta `8.1.0`; nessun codice sotto `src/StructArmed/` viene caricato su PHP < 8.2 (installer e comando controllano `PHP_VERSION_ID >= 80200` e `class_exists`).
- Namespace sorgenti `Algoritma\CodingStandards\StructArmed\...`, test `Algoritma\CodingStandardsTest\StructArmed\...`. `declare(strict_types=1);` ovunque, stile del repo (php-cs-fixer, phpstan level 6).
- Preset condivisi, sempre tutti e sette: PSR4, PER, YAGNI, CODEQUALITY, STABILITY, SOLID, KISS. Non DDD, non MVC.
- Criterio di posizione: **namespace** (regex sul nome completo), non path.
- Chiave regola componente: `<piattaforma>.<componente>.must_reside_in_namespace`, con costante pubblica sul preset.
- Rilevamento, ordine: Oro (`oro/commerce`), Akeneo (`akeneo/pim-community-dev`), Shopware (`shopware/core`), Magento (`magento/framework` o file `bin/magento`), Laravel (`laravel/framework`), Symfony (`symfony/framework-bundle`), altrimenti Generic.
- `structarmed.php` esistente non si sovrascrive. Preset marcati **sperimentali** in README e docblock.
- Test dei preset saltati su PHP < 8.2 (`#[RequiresPhp('>=8.2')]`).

## Review Focus

- Progetto Oro o Akeneo (hanno anche `symfony/framework-bundle`): deve vincere il preset specifico, non Symfony.
- Magento rilevato solo da `bin/magento`, senza `magento/framework` installato.
- Classe nel namespace globale, interfaccia, trait ed enum che corrispondono al matcher: l'interfaccia stessa non va segnalata come violazione per antenato.
- `structarmed.php` già presente: non sovrascritto, né dal comando né dall'installer.
- PHP 8.1 o StructArmed non installato: l'installer non tocca nulla e stampa solo il suggerimento.

## File Structure

```
src/StructArmed/
  Component.php                       value object + named constructors
  Rule/MustResideInRule.php           RuleInterface custom
  Preset/AbstractPlatformPreset.php   preset condivisi + layer + regole componenti
  Preset/GenericPreset.php
  Preset/{Symfony,Laravel,OroCommerce,Akeneo,Magento,Shopware}Preset.php
  Detector/PlatformDetector.php
  Writer/StructArmedConfigWriter.php  (+ StructArmedConfigWriterInterface.php)
  Command/CreateStructArmedConfigCommand.php
tests/StructArmed/...                 stessa struttura
```

La cartella `Matcher/` della spec è tolta (YAGNI): il matcher è dentro `Component`.

---

### Task 1: Dipendenza, CI e spike sull'API di StructArmed

**Files:**
- Modify: `composer.json`, `.github/workflows/ci.yml`, `phpstan8.1.neon`
- Create: `tests/StructArmed/ApiContractTest.php`

**Interfaces:**
- Produces: la conoscenza (documentata in un commento in testa a `ApiContractTest.php`) di: namespace e firma di `RuleInterface`, `ClassNode` (accessor per nome completo, antenati, attributi, tipo class/interface/trait/enum), modo di eseguire un'analisi su una cartella di fixture da test, costruttori dei sette preset (quali accettano `sourcePaths`).

- [ ] **Step 1:** In `composer.json` aggiungi `"suggest": {"boundwize/structarmed": "^0.24 (PHP >=8.2), architecture checks via structarmed.php"}`. Un job CI nuovo `structarmed` (PHP 8.2–8.5) esegue `composer config --unset platform.php && composer require --dev boundwize/structarmed:^0.24 --no-interaction` prima di `vendor/bin/phpunit`. Il job `ci` esistente resta com'è. In `phpstan8.1.neon` escludi `src/StructArmed` e `tests/StructArmed`.
- [ ] **Step 2:** Installa StructArmed in locale (PHP ≥ 8.2) nello stesso modo e leggi i sorgenti in `vendor/boundwize/structarmed/`.
- [ ] **Step 3: Scrivi `ApiContractTest`** con tre test, usando una cartella di fixture in `tests/StructArmed/Fixtures/spike/`: `testPresetCanRegisterCustomRule` (un preset registra una `RuleInterface` che segnala ogni classe; l'analisi produce la violazione), `testSkipAndReplaceWorkOnCustomRuleKey` (`skipRule()` e `replaceRule()` sulla chiave la spengono o la sostituiscono), `testClassNodeExposesWhatTheRuleNeeds` (la regola legge nome completo, antenati, attributi e tipo di dichiarazione).
- [ ] **Step 4:** Esegui `vendor/bin/phpunit tests/StructArmed/ApiContractTest.php`. Atteso: PASS.
- [ ] **Step 5: Gate.** Se uno dei tre test non può passare (API mancante), **fermati** e riporta a Raffaele: il ripiego concordato è l'approccio A (solo `NamingConventionRule`, per nome, senza `MustResideInRule`). Non proseguire ai task successivi.
- [ ] **Step 6: Commit** `composer.json`, `.github/workflows/ci.yml`, `phpstan8.1.neon`, `tests/StructArmed/`.

---

### Task 2: `Component` e `MustResideInRule`

**Files:**
- Create: `src/StructArmed/Component.php`, `src/StructArmed/Rule/MustResideInRule.php`
- Test: `tests/StructArmed/Rule/MustResideInRuleTest.php`, `tests/StructArmed/ComponentTest.php`

**Interfaces:**
- Produces:
  - `final class Component` con `public readonly string $name`, `public readonly string $namespacePattern`, e named constructors `byName(string $name, string $namePattern, string $namespacePattern): self`, `byAncestor(string $name, array $ancestors, string $namespacePattern): self`, `byAttribute(string $name, array $attributes, string $namespacePattern): self` (`list<class-string|string>`), più `slug(): string` (nome in snake_case minuscolo per la chiave).
  - `final class MustResideInRule implements RuleInterface` con `__construct(Component $component)`; `appliesTo(ClassNode): bool`, `evaluate(ClassNode): ?RuleViolation` (firme reali da Task 1).

- [ ] **Step 1: Test `MustResideInRuleTest`** (fixture inline o in `tests/StructArmed/Fixtures/rule/`): `testViolationWhenAncestorMatchesButNamespaceIsWrong`, `testNoViolationInExpectedNamespace`, `testDoesNotApplyToUnmatchedClass`, `testByNameUsesRegexOnFullyQualifiedName`, `testByAttributeMatchesDeclarationAttribute`, `testInterfaceItselfIsNotFlaggedByAncestorMatcher`, `testClassInGlobalNamespaceIsFlagged`. Il messaggio di violazione contiene nome componente e pattern atteso.
- [ ] **Step 2:** Esegui `vendor/bin/phpunit tests/StructArmed/Rule`. Atteso: FAIL (classe mancante).
- [ ] **Step 3:** Implementa `Component` e `MustResideInRule`. Per ancestor e attribute riusa `AncestorMatcher` / `AttributeMatcher` di StructArmed (`matches(ClassNode)`); per name usa `preg_match` sul nome completo.
- [ ] **Step 4:** Esegui i test. Atteso: PASS.
- [ ] **Step 5: Commit.**

---

### Task 3: `AbstractPlatformPreset` e `GenericPreset`

**Files:**
- Create: `src/StructArmed/Preset/AbstractPlatformPreset.php`, `src/StructArmed/Preset/GenericPreset.php`
- Test: `tests/StructArmed/Preset/AbstractPlatformPresetTest.php`, `tests/StructArmed/Preset/SharedPresetKeysTest.php`

**Interfaces:**
- Consumes: `Component`, `MustResideInRule` (Task 2).
- Produces:
  ```php
  abstract class AbstractPlatformPreset implements PresetInterface
  {
      /** @param list<Component> $components  @param list<string> $sourcePaths */
      public function __construct(array $components = [], array $sourcePaths = []);
      public function apply(Architecture $architecture): void;
      abstract protected function platform(): string;                 // es. 'symfony'
      /** @return list<Component> */ abstract protected function components(): array;
      /** @return list<string> */    protected function platformSourcePaths(): array;      // default []
      /** @return array<string, string|list<string>> nome layer => path */ protected function layers(): array; // default []
      /** @return array<string, list<string>> */ protected function ruleset(): array;      // default []
      public static function ruleKey(string $platform, Component $component): string;     // "<platform>.<slug>.must_reside_in_namespace"
  }
  final class GenericPreset extends AbstractPlatformPreset   // platform 'generic', nessun componente/layer/ruleset
  ```
  `apply()`: `sourcePaths` = PSR-4 da `AutoloadPathProvider::getPaths()` ∪ `platformSourcePaths()` ∪ costruttore; applica con `withPreset()` PSR4, PER, YAGNI, CODEQUALITY, STABILITY, SOLID, KISS (passando `sourcePaths` dove il costruttore del preset lo accetta, come da Task 1); registra layer e `ruleset` se non vuoti; una `rule(ruleKey(...), new MustResideInRule($c))` per componente. Componenti passati al costruttore con lo stesso `name` sostituiscono quelli della piattaforma.

- [ ] **Step 1: Test.** `AbstractPlatformPresetTest` con una sottoclasse anonima di test: `testApplyRegistersOneRulePerComponent`, `testConstructorComponentReplacesPlatformComponentWithSameName`, `testSourcePathsAreMerged`, `testLayersAndRulesetAreRegistered`. `SharedPresetKeysTest`: per ogni costante di chiave usata dal pacchetto (es. `SolidPreset::CLASS_MUST_BE_FINAL`, `KissPreset::METHOD_MAX_NESTING_DEPTH`, `Psr4Preset::CLASSES_MUST_MATCH_COMPOSER`) `assertTrue(defined(...))` — fallisce se StructArmed rimuove una chiave. Tutti con `#[RequiresPhp('>=8.2')]`.
- [ ] **Step 2:** Esegui `vendor/bin/phpunit tests/StructArmed/Preset`. Atteso: FAIL.
- [ ] **Step 3:** Implementa le due classi con le firme sopra.
- [ ] **Step 4:** Esegui i test. Atteso: PASS.
- [ ] **Step 5: Commit.**

---

### Task 4: `SymfonyPreset` (riferimento)

**Files:**
- Create: `src/StructArmed/Preset/SymfonyPreset.php`
- Test: `tests/StructArmed/Preset/SymfonyPresetTest.php`

**Interfaces:**
- Consumes: `AbstractPlatformPreset`, `Component` (Task 2–3).
- Produces: `final class SymfonyPreset extends AbstractPlatformPreset`, `platform() = 'symfony'`, `platformSourcePaths() = ['src/']`, costanti pubbliche per ogni componente, tra cui `CONTROLLER_MUST_RESIDE_IN_NAMESPACE`, `ENTITY_...`, `REPOSITORY_...`, `COMMAND_...`, `EVENT_SUBSCRIBER_...`, `MESSAGE_HANDLER_...`, `FORM_TYPE_...` (valori `symfony.<slug>.must_reside_in_namespace`). Docblock di classe: «Experimental».

Tabella (come nella spec): Controller (`byAncestor`, `AbstractController`, `/\\Controller\\/`), Entity (`byAttribute`, `Doctrine\ORM\Mapping\Entity`, `/\\Entity\\/`), Repository (`byAncestor`, `Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository`, `/\\Repository\\/`), Command (`byAttribute`, `AsCommand`, `/\\Command\\/`), EventSubscriber (`byAncestor`, `EventSubscriberInterface`, `/\\EventSubscriber\\/`), MessageHandler (`byAttribute`, `AsMessageHandler`, `/\\MessageHandler\\/`), Form type (`byAncestor`, `AbstractType`, `/\\Form\\/`). Layer: Controller, Entity, Repository, Service per namespace. `ruleset`: `Controller → [Service, Entity, Repository]`, `Repository → [Entity]`, `Entity → []`.

- [ ] **Step 1: Test.** `testApplyRegistersEverySharedPresetAndEveryComponentRule`, `testEveryComponentHasPublicKeyConstant`, `testControllerOutsideControllerNamespaceIsReported` (fixture), `testSkipRuleSilencesComponent`.
- [ ] **Step 2:** Esegui. Atteso: FAIL.
- [ ] **Step 3:** Implementa il preset con la tabella sopra.
- [ ] **Step 4:** Esegui. Atteso: PASS.
- [ ] **Step 5: Commit.**

---

### Task 5: Altri cinque preset di piattaforma

**Files:**
- Create: `src/StructArmed/Preset/{Laravel,OroCommerce,Akeneo,Magento,Shopware}Preset.php`
- Test: `tests/StructArmed/Preset/{Laravel,OroCommerce,Akeneo,Magento,Shopware}PresetTest.php`

**Interfaces:**
- Consumes: come Task 4. Stesso contratto di `SymfonyPreset`; `platform()` = `laravel`, `oro`, `akeneo`, `magento`, `shopware`.
- `platformSourcePaths()`: Laravel `['app/']`; Oro `['src/']`; Akeneo `['src/']`; Magento `['app/code/']`; Shopware `['custom/plugins/', 'src/']`.

Le tabelle sono **bozze sperimentali** partite dalle convenzioni ufficiali (la bozza sta nel docblock di ciascun preset, il team le rivede dopo). Minimo per ognuna: Laravel — Controller (`byAncestor` `Illuminate\Routing\Controller` → `\Http\Controllers\`), Model (`Illuminate\Database\Eloquent\Model` → `\Models\`), Job (`byAttribute`/ancestor `ShouldQueue` → `\Jobs\`), Event, Listener, Policy, FormRequest (`\Http\Requests\`), Middleware; Oro — Controller, Entity (`\Entity\`), Repository, EventListener, Form type, Migration (`\Migrations\Schema\`); Akeneo — Controller, Entity/Model, Repository, Command, Reader/Processor/Writer (job steps); Magento — Controller action (`ActionInterface` → `\Controller\`), Block (`\Block\`), Model, Observer (`ObserverInterface` → `\Observer\`), Plugin (`\Plugin\`), Api interface (`\Api\`), Setup patch (`\Setup\Patch\`); Shopware — Controller (`\Controller\`), Entity/Definition (`EntityDefinition` → `\Content\...\`), Subscriber (`EventSubscriberInterface` → `\Subscriber\`), ScheduledTask, Flow action, Migration (`MigrationStep` → `\Migration\`).

- [ ] **Step 1: Test per preset.** Stesso schema di `SymfonyPresetTest` (shared presets, una regola per componente, costanti pubbliche, un caso di violazione e uno senza). Per Magento aggiungi `testSourcePathsIncludeAppCode`.
- [ ] **Step 2:** Esegui `vendor/bin/phpunit tests/StructArmed/Preset`. Atteso: FAIL per i cinque preset nuovi.
- [ ] **Step 3:** Implementa i cinque preset (i task sono indipendenti tra loro e parallelizzabili).
- [ ] **Step 4:** Esegui. Atteso: PASS.
- [ ] **Step 5: Commit.**

---

### Task 6: `PlatformDetector`

**Files:**
- Create: `src/StructArmed/Detector/PlatformDetector.php`
- Test: `tests/StructArmed/Detector/PlatformDetectorTest.php`

**Interfaces:**
- Produces:
  ```php
  final class PlatformDetector
  {
      /** @param (callable(string): bool)|null $packageDetector  @param (callable(string): bool)|null $fileExists */
      public function __construct(?callable $packageDetector = null, ?callable $fileExists = null);
      /** @return class-string<AbstractPlatformPreset> */
      public function detect(string $projectRoot): string;
  }
  ```
  Default `packageDetector`: `InstalledVersions::isInstalled` (stesso pattern di `RectorConfigWriter`). Magento: `magento/framework` installato o `$projectRoot/bin/magento` esiste.

- [ ] **Step 1: Test** (data provider): un caso per piattaforma; `testOroWinsOverSymfony` (`oro/commerce` + `symfony/framework-bundle` → `OroCommercePreset`); `testAkeneoWinsOverSymfony`; `testMagentoDetectedFromBinMagentoOnly`; `testFallbackIsGenericPreset`.
- [ ] **Step 2:** Esegui. Atteso: FAIL.
- [ ] **Step 3:** Implementa `detect()` con l'ordine dei Global Constraints.
- [ ] **Step 4:** Esegui. Atteso: PASS.
- [ ] **Step 5: Commit.**

---

### Task 7: Writer, comando, installer, README

**Files:**
- Create: `src/StructArmed/Writer/StructArmedConfigWriterInterface.php`, `src/StructArmed/Writer/StructArmedConfigWriter.php`, `src/StructArmed/Command/CreateStructArmedConfigCommand.php`
- Modify: `src/Composer/CommandProvider.php`, `src/Composer/Installer.php`, `README.md`, `tests/Composer/CommandProviderTest.php`, `tests/Composer/InstallerTest.php`
- Test: `tests/StructArmed/Writer/StructArmedConfigWriterTest.php`, `tests/StructArmed/Command/CreateStructArmedConfigCommandTest.php`

**Interfaces:**
- Consumes: `PlatformDetector::detect(string $projectRoot): string` (Task 6).
- Produces:
  - `interface StructArmedConfigWriterInterface { public function writeConfigFile(?string $filename = null, bool $noDev = false): void; }`
  - `final class StructArmedConfigWriter implements StructArmedConfigWriterInterface` con `__construct(?PlatformDetector $detector = null)`; scrive `structarmed.php` (default) con `return Architecture::define()->withPreset(new <Preset>())` e commenti `// ->skipRule(...)` come nella spec; `noDev` passa `sourcePaths` senza `autoload-dev`; se il file esiste non lo tocca.
  - `CreateStructArmedConfigCommand`, nome `algoritma-structarmed-create-config`, opzione `--no-dev`, `getConfigWriter()` / `setConfigWriter()` come `CreateRectorConfigCommand`; esce con 0.
  - `CommandProvider::getCommands()` restituisce 4 comandi (il quarto è questo) solo se `PHP_VERSION_ID >= 80200`; altrimenti 3.
  - `Installer::createStructArmedConfig(): void`, chiamato da `installCommands()`; se `PHP_VERSION_ID < 80200` o StructArmed non installato, non scrive e stampa `composer require --dev boundwize/structarmed`; script Composer `structarmed` => `structarmed analyse` aggiunto in `requestAddComposerScripts()` solo se StructArmed è installato.

- [ ] **Step 1: Test writer.** `testWritesConfigWithDetectedPreset` (per Symfony e Generic), `testDoesNotOverwriteExistingFile`, `testNoDevOption`. **Test comando**: stesso schema di `CreateRectorConfigCommandTest` (`structarmed.php`, `$noDev`). **Test installer/provider**: `CommandProviderTest` accetta 4 comandi su PHP ≥ 8.2; `InstallerTest::testStructArmedConfigSkippedWhenNotInstalled` e `testStructArmedScriptAddedWhenInstalled`.
- [ ] **Step 2:** Esegui `vendor/bin/phpunit`. Atteso: FAIL sui nuovi test.
- [ ] **Step 3:** Implementa writer, comando, e le modifiche a `CommandProvider` e `Installer`. Aggiorna il test esistente di `CommandProviderTest` (oggi `assertCount(3, ...)`).
- [ ] **Step 4:** README: sezione «StructArmed (sperimentale)» con installazione, comando `algoritma-structarmed-create-config`, esempio di personalizzazione (`skipRule`, `replaceRule`, `components: [...]`, `sourcePaths: [...]`), elenco piattaforme rilevate e avviso che le tabelle sono bozze.
- [ ] **Step 5:** Esegui `vendor/bin/phpunit`, `vendor/bin/phpstan analyse --configuration=phpstan.neon`, `vendor/bin/php-cs-fixer fix --dry-run --diff`, `vendor/bin/rector process --dry-run`. Atteso: tutti verdi.
- [ ] **Step 6: Commit.**
