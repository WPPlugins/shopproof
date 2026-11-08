/* Shopproof storefront widgets. Built from packages/widgets; do not edit by hand. GPL-2.0-or-later. */
(() => {
  // src/dom.mjs
  var counter = 0;
  function uid(prefix) {
    counter += 1;
    return `shopproof-${prefix}-${counter}`;
  }
  function h(doc, tag, attrs = {}, children = []) {
    const el = doc.createElement(tag);
    for (const [name, value] of Object.entries(attrs)) {
      if (value === void 0 || value === false) continue;
      el.setAttribute(name, value === true ? "" : value);
    }
    for (const child of children) {
      if (child === null || child === void 0 || child === false) continue;
      el.append(typeof child === "string" ? doc.createTextNode(child) : child);
    }
    return el;
  }
  function readJsonChild(el) {
    const script = el.querySelector('script[type="application/json"]');
    if (!script) return null;
    try {
      return JSON.parse((script.textContent || "").replace(/<!--[\s\S]*?-->/g, ""));
    } catch {
      return null;
    }
  }
  var BASE_CSS = `
:where(.shopproof) { display: block; }
:where(.shopproof label) { display: block; }
:where(.shopproof input, .shopproof textarea, .shopproof button) { font: inherit; min-block-size: 2.75rem; max-inline-size: 100%; }
:where(.shopproof .shopproof-field) { margin-block: 0 1rem; }
:where(.shopproof-withdrawal input, .shopproof-withdrawal textarea) { box-sizing: border-box; inline-size: 100%; max-inline-size: 32rem; padding: 0.5rem 0.75rem; border: 1px solid; color: inherit; }
:where(.shopproof-withdrawal button) { padding: 0.75rem 1.5rem; cursor: pointer; }
:where(.shopproof .shopproof-hint) { display: block; }
:where(.shopproof .shopproof-error-summary a) { display: inline-block; min-block-size: 1.5rem; }
:where(.shopproof [aria-invalid="true"]) { outline: 2px solid currentColor; outline-offset: 2px; }
:where(.shopproof dt) { font-weight: bold; }
:where(.shopproof dd) { margin-inline-start: 0; margin-block-end: 0.75rem; }
:where(.shopproof .shopproof-warnings, .shopproof .shopproof-multiline) { white-space: pre-line; }
`;
  function ensureStyles(doc) {
    if (doc.getElementById("shopproof-widgets-css")) return;
    const style = doc.createElement("style");
    style.id = "shopproof-widgets-css";
    style.textContent = BASE_CSS;
    doc.head.append(style);
  }

  // src/guarantee.mjs
  var GuaranteeNotice = class extends HTMLElement {
    connectedCallback() {
      if (this.dataset.ready) return;
      this.dataset.ready = "1";
      const src = this.getAttribute("src");
      const alt = this.getAttribute("alt");
      if (!src || !/^https:\/\//i.test(src) || !alt) {
        this.replaceChildren();
        return;
      }
      ensureStyles(this.ownerDocument);
      const doc = this.ownerDocument;
      const img = h(doc, "img", { src, alt, loading: "lazy", decoding: "async" });
      img.style.maxInlineSize = "100%";
      img.style.blockSize = "auto";
      this.replaceChildren(h(doc, "figure", { class: "shopproof shopproof-guarantee" }, [img]));
    }
  };

  // ../rules/data/strings/withdrawal-labels.json
  var withdrawal_labels_default = {
    _note: "Safe default UI strings per country. Laws allow 'or equally unambiguous wording'. Source and confidence per entry; change only through a reviewed rules update.",
    labels: {
      AT: {
        language: "de",
        withdraw_button: "Vertrag widerrufen",
        confirm_button: "Widerruf best\xE4tigen",
        order_button: null,
        source: "https://www.ris.bka.gv.at/eli/bgbl/I/2026/59/20260728",
        confidence: "high"
      },
      DE: {
        language: "de",
        withdraw_button: "Vertrag widerrufen",
        confirm_button: "Widerruf best\xE4tigen",
        order_button: "zahlungspflichtig bestellen",
        source: "https://www.gesetze-im-internet.de/bgb/__356a.html",
        confidence: "high"
      },
      FR: {
        language: "fr",
        withdraw_button: "renoncer au contrat ici",
        confirm_button: "confirmer la r\xE9tractation",
        order_button: "commande avec obligation de paiement",
        source: "https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000053303365",
        confidence: "medium"
      },
      IT: {
        language: "it",
        withdraw_button: "recedere dal contratto qui",
        confirm_button: "conferma recesso",
        order_button: "ordine con obbligo di pagare",
        source: "https://www.normattiva.it/uri-res/N2Ls?urn:nir:stato:decreto.legislativo:2005-09-06;206~art54bis",
        confidence: "high"
      },
      NL: {
        language: "nl",
        withdraw_button: "hier de overeenkomst ontbinden",
        confirm_button: "ontbinding bevestigen",
        order_button: "bestelling met betalingsverplichting",
        source: "https://ondernemersplein.overheid.nl/wetswijzigingen/webshops-moeten-een-herroepingsknop-hebben/",
        confidence: "medium"
      },
      EU: {
        language: "en",
        withdraw_button: "Withdraw from contract here",
        confirm_button: "Confirm withdrawal",
        order_button: "Order with obligation to pay",
        source: "https://eur-lex.europa.eu/eli/dir/2023/2673/oj",
        confidence: "high"
      }
    }
  };

  // src/text.mjs
  var TEXT = {
    en: {
      withdrawHeading: "Withdraw from your contract",
      withdrawIntro: "Use this form to withdraw from your purchase. You do not need to give a reason. Fields marked * are required.",
      name: "Name",
      email: "Email address",
      order: "Order number",
      orderDate: "Order date",
      items: "Items you are returning",
      itemsHint: "Leave empty to withdraw from the whole order.",
      errorSummary: "Please correct the following:",
      errRequired: "{field}: please fill in this field.",
      errEmail: "Enter a valid email address.",
      sending: "Sending...",
      successHeading: "Your withdrawal has been received",
      successBody: "We received your withdrawal on {date} at {time} and sent a receipt to {email}. The shop will check it and contact you about the next steps.",
      successNoReceipt: "We received your withdrawal on {date} at {time}, but we could not email a receipt to {email}. Please save or print this page now: it is your confirmation and shows the details you sent. The shop will check your withdrawal and contact you about the next steps.",
      reference: "Reference",
      failure: "Your withdrawal could not be sent. Please try again, or contact the shop directly to withdraw.",
      pickerLooking: "Looking up the items of your order...",
      pickerFound: "The items of your order are listed below.",
      pickerNone: "We could not list the items of this order. Please describe them below, or leave the field empty for the whole order.",
      pickerHint: "Tick the items you are returning. Leave all unticked to withdraw from the whole order.",
      quantity: "How many",
      pickerExcluded: "Excluded from withdrawal by the shop.",
      details: "Additional information",
      detailsHint: "Anything else you want to tell the shop. You do not need to give a reason for withdrawing.",
      periodNote: "This shop gives you {days} days from receiving your order to withdraw.",
      orderOptional: "Optional if you use the email address from your order.",
      exclusionNote: "This shop excludes some items from withdrawal: {list}. If you think this is wrong for your item, you can still send your withdrawal, and the shop will check it.",
      privacyNote: "Please see our {link}.",
      privacyLink: "privacy notice",
      safetyHeading: "Product safety information",
      manufacturer: "Manufacturer",
      responsiblePerson: "Person responsible in the EU",
      identifiers: "Product identification",
      warnings: "Warnings and safety information",
      safetySummary: "Product safety (manufacturer: {name})",
      hazardHeading: "Hazard labelling",
      hazardStatements: "Hazard statements",
      precautions: "Precautionary statements"
    },
    de: {
      withdrawHeading: "Widerruf erkl\xE4ren",
      withdrawIntro: "Mit diesem Formular widerrufen Sie Ihren Kauf. Eine Begr\xFCndung ist nicht n\xF6tig. Felder mit * sind Pflichtfelder.",
      name: "Name",
      email: "E-Mail-Adresse",
      order: "Bestellnummer",
      orderDate: "Bestelldatum",
      items: "Betroffene Artikel",
      itemsHint: "Leer lassen, um die ganze Bestellung zu widerrufen.",
      errorSummary: "Bitte korrigieren Sie Folgendes:",
      errRequired: "{field}: Bitte ausf\xFCllen.",
      errEmail: "Bitte geben Sie eine g\xFCltige E-Mail-Adresse an.",
      sending: "Wird gesendet ...",
      successHeading: "Ihr Widerruf ist eingegangen",
      successBody: "Wir haben Ihren Widerruf am {date} um {time} erhalten und eine Eingangsbest\xE4tigung an {email} gesendet. Der Shop pr\xFCft ihn und meldet sich bei Ihnen zu den n\xE4chsten Schritten.",
      successNoReceipt: "Wir haben Ihren Widerruf am {date} um {time} erhalten, konnten aber keine Eingangsbest\xE4tigung an {email} senden. Bitte speichern oder drucken Sie diese Seite jetzt: Sie ist Ihre Best\xE4tigung und zeigt Ihre gesendeten Angaben. Der Shop pr\xFCft Ihren Widerruf und meldet sich bei Ihnen zu den n\xE4chsten Schritten.",
      reference: "Referenz",
      failure: "Ihr Widerruf konnte nicht gesendet werden. Bitte versuchen Sie es erneut oder widerrufen Sie direkt beim Shop.",
      pickerLooking: "Die Artikel Ihrer Bestellung werden gesucht ...",
      pickerFound: "Die Artikel Ihrer Bestellung stehen unten.",
      pickerNone: "Die Artikel dieser Bestellung konnten nicht angezeigt werden. Bitte beschreiben Sie sie unten oder lassen Sie das Feld leer f\xFCr die ganze Bestellung.",
      pickerHint: "Kreuzen Sie die Artikel an, die Sie zur\xFCcksenden. Nichts ankreuzen, um die ganze Bestellung zu widerrufen.",
      quantity: "Anzahl",
      pickerExcluded: "Vom Shop vom Widerruf ausgenommen.",
      details: "Weitere Angaben",
      detailsHint: "Was Sie dem Shop sonst noch mitteilen m\xF6chten. Sie m\xFCssen den Widerruf nicht begr\xFCnden.",
      periodNote: "Dieser Shop gibt Ihnen ab Erhalt Ihrer Bestellung {days} Tage Zeit f\xFCr den Widerruf.",
      orderOptional: "Optional, wenn Sie die E-Mail-Adresse Ihrer Bestellung angeben.",
      exclusionNote: "Dieser Shop schlie\xDFt einige Artikel vom Widerruf aus: {list}. Wenn Sie meinen, dass das f\xFCr Ihren Artikel nicht stimmt, k\xF6nnen Sie Ihren Widerruf trotzdem senden, und der Shop pr\xFCft ihn.",
      privacyNote: "Bitte beachten Sie unsere {link}.",
      privacyLink: "Datenschutzerkl\xE4rung",
      safetyHeading: "Informationen zur Produktsicherheit",
      manufacturer: "Hersteller",
      responsiblePerson: "Verantwortliche Person in der EU",
      identifiers: "Produktkennzeichnung",
      warnings: "Warnhinweise und Sicherheitsinformationen",
      safetySummary: "Produktsicherheit (Hersteller: {name})",
      hazardHeading: "Gefahrenkennzeichnung",
      hazardStatements: "Gefahrenhinweise",
      precautions: "Sicherheitshinweise"
    },
    fr: {
      withdrawHeading: "Exercer votre droit de r\xE9tractation",
      withdrawIntro: "Utilisez ce formulaire pour vous r\xE9tracter de votre achat. Vous n'avez pas \xE0 donner de motif. Les champs marqu\xE9s * sont obligatoires.",
      name: "Nom",
      email: "Adresse e-mail",
      order: "Num\xE9ro de commande",
      orderDate: "Date de commande",
      items: "Articles concern\xE9s",
      itemsHint: "Laissez vide pour vous r\xE9tracter de toute la commande.",
      errorSummary: "Veuillez corriger les points suivants :",
      errRequired: "{field} : veuillez remplir ce champ.",
      errEmail: "Veuillez saisir une adresse e-mail valide.",
      sending: "Envoi en cours...",
      successHeading: "Votre r\xE9tractation a bien \xE9t\xE9 re\xE7ue",
      successBody: "Nous avons re\xE7u votre r\xE9tractation le {date} \xE0 {time} et envoy\xE9 un accus\xE9 de r\xE9ception \xE0 {email}. La boutique va l'examiner et vous contactera pour la suite.",
      successNoReceipt: "Nous avons re\xE7u votre r\xE9tractation le {date} \xE0 {time}, mais nous n'avons pas pu envoyer d'accus\xE9 de r\xE9ception \xE0 {email}. Veuillez enregistrer ou imprimer cette page maintenant : elle vaut confirmation et reprend les informations envoy\xE9es. La boutique va examiner votre r\xE9tractation et vous contactera pour la suite.",
      reference: "R\xE9f\xE9rence",
      failure: "Votre r\xE9tractation n'a pas pu \xEAtre envoy\xE9e. Veuillez r\xE9essayer ou contacter directement la boutique pour vous r\xE9tracter.",
      pickerLooking: "Recherche des articles de votre commande...",
      pickerFound: "Les articles de votre commande sont list\xE9s ci-dessous.",
      pickerNone: "Nous n'avons pas pu afficher les articles de cette commande. D\xE9crivez-les ci-dessous, ou laissez le champ vide pour toute la commande.",
      pickerHint: "Cochez les articles que vous renvoyez. Ne cochez rien pour vous r\xE9tracter de toute la commande.",
      quantity: "Quantit\xE9",
      pickerExcluded: "Exclu de la r\xE9tractation par la boutique.",
      details: "Informations compl\xE9mentaires",
      detailsHint: "Tout ce que vous souhaitez dire \xE0 la boutique. Vous n'avez pas \xE0 justifier votre r\xE9tractation.",
      periodNote: "Cette boutique vous laisse {days} jours \xE0 compter de la r\xE9ception de votre commande pour vous r\xE9tracter.",
      orderOptional: "Facultatif si vous indiquez l'adresse e-mail de votre commande.",
      exclusionNote: "Cette boutique exclut certains articles de la r\xE9tractation : {list}. Si vous pensez que cela ne concerne pas votre article, vous pouvez quand m\xEAme envoyer votre r\xE9tractation, et la boutique l'examinera.",
      privacyNote: "Veuillez consulter notre {link}.",
      privacyLink: "politique de confidentialit\xE9",
      safetyHeading: "Informations sur la s\xE9curit\xE9 du produit",
      manufacturer: "Fabricant",
      responsiblePerson: "Personne responsable dans l'UE",
      identifiers: "Identification du produit",
      warnings: "Avertissements et informations de s\xE9curit\xE9",
      safetySummary: "S\xE9curit\xE9 du produit (fabricant : {name})",
      hazardHeading: "\xC9tiquetage des dangers",
      hazardStatements: "Mentions de danger",
      precautions: "Conseils de prudence"
    },
    it: {
      withdrawHeading: "Esercita il diritto di recesso",
      withdrawIntro: "Usa questo modulo per recedere dal tuo acquisto. Non \xE8 necessario indicare un motivo. I campi contrassegnati da * sono obbligatori.",
      name: "Nome e cognome",
      email: "Indirizzo e-mail",
      order: "Numero d'ordine",
      orderDate: "Data dell'ordine",
      items: "Articoli interessati",
      itemsHint: "Lascia vuoto per recedere dall'intero ordine.",
      errorSummary: "Correggi quanto segue:",
      errRequired: "{field}: compila questo campo.",
      errEmail: "Inserisci un indirizzo e-mail valido.",
      sending: "Invio in corso...",
      successHeading: "Abbiamo ricevuto il tuo recesso",
      successBody: "Abbiamo ricevuto il tuo recesso il {date} alle {time} e inviato una conferma di ricezione a {email}. Il negozio lo verificher\xE0 e ti contatter\xE0 per i passi successivi.",
      successNoReceipt: "Abbiamo ricevuto il tuo recesso il {date} alle {time}, ma non \xE8 stato possibile inviare una conferma di ricezione a {email}. Salva o stampa subito questa pagina: \xE8 la tua conferma e riporta i dati che hai inviato. Il negozio verificher\xE0 il recesso e ti contatter\xE0 per i passi successivi.",
      reference: "Riferimento",
      failure: "Non \xE8 stato possibile inviare il recesso. Riprova oppure contatta direttamente il negozio per recedere.",
      pickerLooking: "Ricerca degli articoli del tuo ordine...",
      pickerFound: "Gli articoli del tuo ordine sono elencati qui sotto.",
      pickerNone: "Non \xE8 stato possibile mostrare gli articoli di questo ordine. Descrivili qui sotto, oppure lascia il campo vuoto per l'intero ordine.",
      pickerHint: "Seleziona gli articoli che restituisci. Non selezionare nulla per recedere dall'intero ordine.",
      quantity: "Quantit\xE0",
      pickerExcluded: "Escluso dal recesso dal negozio.",
      details: "Informazioni aggiuntive",
      detailsHint: "Qualsiasi altra cosa vuoi comunicare al negozio. Non \xE8 necessario motivare il recesso.",
      periodNote: "Questo negozio ti concede {days} giorni dal ricevimento dell'ordine per recedere.",
      orderOptional: "Facoltativo se indichi l'indirizzo email del tuo ordine.",
      exclusionNote: "Questo negozio esclude alcuni articoli dal recesso: {list}. Se pensi che non valga per il tuo articolo, puoi comunque inviare il recesso e il negozio lo verificher\xE0.",
      privacyNote: "Ti invitiamo a leggere la nostra {link}.",
      privacyLink: "informativa sulla privacy",
      safetyHeading: "Informazioni sulla sicurezza del prodotto",
      manufacturer: "Fabbricante",
      responsiblePerson: "Persona responsabile nell'UE",
      identifiers: "Identificazione del prodotto",
      warnings: "Avvertenze e informazioni sulla sicurezza",
      safetySummary: "Sicurezza del prodotto (fabbricante: {name})",
      hazardHeading: "Etichettatura di pericolo",
      hazardStatements: "Indicazioni di pericolo",
      precautions: "Consigli di prudenza"
    },
    nl: {
      withdrawHeading: "Overeenkomst ontbinden",
      withdrawIntro: "Met dit formulier ontbindt u uw aankoop. U hoeft geen reden op te geven. Velden met * zijn verplicht.",
      name: "Naam",
      email: "E-mailadres",
      order: "Bestelnummer",
      orderDate: "Besteldatum",
      items: "Betreffende artikelen",
      itemsHint: "Laat leeg om de hele bestelling te ontbinden.",
      errorSummary: "Corrigeer het volgende:",
      errRequired: "{field}: vul dit veld in.",
      errEmail: "Vul een geldig e-mailadres in.",
      sending: "Bezig met verzenden...",
      successHeading: "Uw ontbinding is ontvangen",
      successBody: "We hebben uw ontbinding ontvangen op {date} om {time} en een ontvangstbevestiging gestuurd naar {email}. De winkel bekijkt deze en neemt contact met u op over de volgende stappen.",
      successNoReceipt: "We hebben uw ontbinding ontvangen op {date} om {time}, maar we konden geen ontvangstbevestiging sturen naar {email}. Sla deze pagina nu op of druk haar af: dit is uw bevestiging met de gegevens die u hebt verstuurd. De winkel bekijkt uw ontbinding en neemt contact met u op over de volgende stappen.",
      reference: "Referentie",
      failure: "Uw ontbinding kon niet worden verzonden. Probeer het opnieuw of neem rechtstreeks contact op met de winkel om te ontbinden.",
      pickerLooking: "De artikelen van uw bestelling worden opgezocht...",
      pickerFound: "De artikelen van uw bestelling staan hieronder.",
      pickerNone: "We konden de artikelen van deze bestelling niet tonen. Beschrijf ze hieronder, of laat het veld leeg voor de hele bestelling.",
      pickerHint: "Vink de artikelen aan die u terugstuurt. Vink niets aan om de hele bestelling te ontbinden.",
      quantity: "Aantal",
      pickerExcluded: "Door de winkel uitgesloten van ontbinding.",
      details: "Aanvullende informatie",
      detailsHint: "Wat u de winkel verder wilt laten weten. U hoeft geen reden voor de ontbinding op te geven.",
      periodNote: "Deze winkel geeft u {days} dagen na ontvangst van uw bestelling om de overeenkomst te ontbinden.",
      orderOptional: "Optioneel als u het e-mailadres van uw bestelling invult.",
      exclusionNote: "Deze winkel sluit sommige artikelen uit van herroeping: {list}. Denkt u dat dit voor uw artikel niet klopt, dan kunt u uw herroeping toch versturen en bekijkt de winkel die.",
      privacyNote: "Zie onze {link}.",
      privacyLink: "privacyverklaring",
      safetyHeading: "Informatie over productveiligheid",
      manufacturer: "Fabrikant",
      responsiblePerson: "Verantwoordelijke persoon in de EU",
      identifiers: "Productidentificatie",
      warnings: "Waarschuwingen en veiligheidsinformatie",
      safetySummary: "Productveiligheid (fabrikant: {name})",
      hazardHeading: "Gevarenetikettering",
      hazardStatements: "Gevarenaanduidingen",
      precautions: "Veiligheidsaanbevelingen"
    }
  };

  // src/i18n.mjs
  var LABELS = withdrawal_labels_default.labels;
  var LANGUAGES = ["en", "de", "fr", "it", "nl"];
  function pickLanguage(tag) {
    const base = String(tag || "").toLowerCase().split(/[-_]/)[0];
    return LANGUAGES.includes(base) ? base : "en";
  }
  function t(lang, key, vars = {}, given = void 0) {
    const own = given && typeof given[key] === "string" ? given[key] : void 0;
    const s = own ?? TEXT[pickLanguage(lang)]?.[key] ?? TEXT.en?.[key] ?? key;
    return s.replace(/\{(\w+)\}/g, (m, name) => name in vars ? String(vars[name]) : m);
  }
  var LANGUAGE_COUNTRY = { en: "EU", de: "DE", fr: "FR", it: "IT", nl: "NL" };
  function capitalize(label, lang) {
    const s = String(label || "");
    return s ? s.charAt(0).toLocaleUpperCase(lang || void 0) + s.slice(1) : s;
  }
  function labelsFor(country, pageLang = "") {
    const own = LABELS[String(country || "").toUpperCase()];
    const base = String(pageLang || "").toLowerCase().split(/[-_]/)[0];
    const byPage = LABELS[LANGUAGE_COUNTRY[base]];
    const entry = (own && (!byPage || own.language === base) ? own : byPage) ?? own ?? LABELS.EU;
    return {
      ...entry,
      withdraw_button: capitalize(entry.withdraw_button, entry.language),
      confirm_button: capitalize(entry.confirm_button, entry.language)
    };
  }

  // src/safety.mjs
  var SAFETY_CSS = `
:where(.shopproof-safety summary) { cursor: pointer; min-block-size: 1.5rem; }
.shopproof-compact > details > summary { list-style: none; }
.shopproof-compact > details > summary::-webkit-details-marker { display: none; }
.shopproof-compact > details > summary::after { content: ""; display: inline-block; inline-size: 0.45em; block-size: 0.45em; margin-inline-start: 0.5em; border-inline-end: 2px solid currentColor; border-block-end: 2px solid currentColor; transform: translateY(-0.2em) rotate(45deg); }
.shopproof-compact > details[open] > summary::after { transform: translateY(0.1em) rotate(-135deg); }
:where(.shopproof-safety details > dl) { margin-block-start: 0.75rem; }
:where(.shopproof-hazard) { margin-block-end: 1rem; }
:where(.shopproof-hazard p) { margin-block: 0 0.5rem; }
:where(.shopproof-hazard ul) { margin-block: 0 0.75rem; padding-inline-start: 1.25rem; }
:where(.shopproof-hazard-label) { font-weight: bold; }
:where(.shopproof-hazard-pictograms) { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.shopproof-hazard-pictograms img { inline-size: 4rem; block-size: 4rem; max-inline-size: 4rem; object-fit: contain; }
`;
  function partyNodes(doc, party) {
    if (!party || !party.name) return null;
    const nodes = [h(doc, "span", {}, [String(party.name)])];
    if (party.address) nodes.push(h(doc, "br"), String(party.address));
    if (party.email) {
      nodes.push(h(doc, "br"), h(doc, "a", { href: `mailto:${party.email}` }, [String(party.email)]));
    }
    if (party.url && /^https?:\/\//i.test(party.url)) {
      nodes.push(h(doc, "br"), h(doc, "a", { href: party.url }, [String(party.url)]));
    }
    return h(doc, "dd", { class: "shopproof-multiline" }, nodes);
  }
  function statements(list) {
    return Array.isArray(list) ? list.filter((s) => s && s.text) : [];
  }
  function hazardNodes(doc, hazard, text2) {
    if (!hazard || typeof hazard !== "object") return null;
    const pictograms = (Array.isArray(hazard.pictograms) ? hazard.pictograms : []).filter(
      (p) => p && p.src && /^(https?:\/\/|\/)/i.test(p.src)
    );
    const hs = statements(hazard.statements);
    const ps = statements(hazard.precautions);
    if (!pictograms.length && !hazard.signalWord && !hs.length && !ps.length) return null;
    const list = (items, label) => items.length ? [
      h(doc, "p", { class: "shopproof-hazard-label" }, [label]),
      h(
        doc,
        "ul",
        {},
        items.map((s) => h(doc, "li", {}, [s.code ? `${s.code}: ${s.text}` : String(s.text)]))
      )
    ] : [];
    return h(
      doc,
      "div",
      { class: "shopproof-hazard", role: "group", "aria-label": text2("hazardHeading") },
      [
        pictograms.length ? h(
          doc,
          "p",
          { class: "shopproof-hazard-pictograms" },
          pictograms.map(
            (p) => h(doc, "img", {
              src: p.src,
              alt: String(p.alt || p.code || ""),
              width: "64",
              height: "64",
              loading: "lazy"
            })
          )
        ) : null,
        hazard.signalWord ? h(doc, "p", { class: "shopproof-signal-word" }, [
          h(doc, "strong", {}, [String(hazard.signalWord)])
        ]) : null,
        ...list(hs, text2("hazardStatements")),
        ...list(ps, text2("precautions"))
      ]
    );
  }
  var SafetyInfo = class extends HTMLElement {
    connectedCallback() {
      if (this.dataset.ready) return;
      this.dataset.ready = "1";
      const data = readJsonChild(this);
      const doc = this.ownerDocument;
      const lang = pickLanguage(
        this.getAttribute("lang") || doc.documentElement.getAttribute("lang")
      );
      const text2 = (key, vars) => t(lang, key, vars, data && data.text);
      const maker = data && data.manufacturer && data.manufacturer.name;
      const hazard = data ? hazardNodes(doc, data.hazard, text2) : null;
      if (!maker && !hazard) {
        this.replaceChildren();
        return;
      }
      ensureStyles(doc);
      if (!doc.getElementById("shopproof-safety-css")) {
        doc.head.append(h(doc, "style", { id: "shopproof-safety-css" }, [SAFETY_CSS]));
      }
      const items = [];
      if (maker) {
        items.push(h(doc, "dt", {}, [text2("manufacturer")]), partyNodes(doc, data.manufacturer));
        const rp = partyNodes(doc, data.responsiblePerson);
        if (rp) items.push(h(doc, "dt", {}, [text2("responsiblePerson")]), rp);
        const ids = Array.isArray(data.identifiers) ? data.identifiers.filter((i) => i && i.value) : [];
        if (ids.length) {
          items.push(
            h(doc, "dt", {}, [text2("identifiers")]),
            h(doc, "dd", {}, [
              h(
                doc,
                "ul",
                {},
                ids.map(
                  (i) => h(doc, "li", {}, [i.label ? `${i.label}: ${i.value}` : String(i.value)])
                )
              )
            ])
          );
        }
        if (data.warnings) {
          items.push(
            h(doc, "dt", {}, [text2("warnings")]),
            h(doc, "dd", { class: "shopproof-warnings" }, [String(data.warnings)])
          );
        }
      }
      const details = items.length ? h(doc, "dl", {}, items) : null;
      if (this.getAttribute("layout") === "compact") {
        this.replaceChildren(
          h(
            doc,
            "section",
            {
              class: "shopproof shopproof-safety shopproof-compact",
              "aria-label": text2("safetyHeading")
            },
            [
              hazard,
              details ? h(doc, "details", {}, [
                h(doc, "summary", {}, [text2("safetySummary", { name: String(maker) })]),
                details
              ]) : null
            ]
          )
        );
        return;
      }
      const level = Math.min(6, Math.max(2, Number(this.getAttribute("heading-level")) || 2));
      const headingId = uid("safety-heading");
      this.replaceChildren(
        h(doc, "section", { class: "shopproof shopproof-safety", "aria-labelledby": headingId }, [
          // heading-class lets the merchant pick one of the theme's smaller heading styles.
          h(
            doc,
            `h${level}`,
            { id: headingId, class: this.getAttribute("heading-class") || void 0 },
            [text2("safetyHeading")]
          ),
          hazard,
          details
        ])
      );
    }
  };

  // src/withdrawal.mjs
  function pageLangOf(el) {
    return el.getAttribute("lang") || el.ownerDocument.documentElement.getAttribute("lang") || "";
  }
  function languageOf(el, fallback) {
    return pickLanguage(pageLangOf(el) || fallback);
  }
  function labelLang(labelLanguage, uiLanguage) {
    return labelLanguage && labelLanguage !== uiLanguage ? labelLanguage : void 0;
  }
  var WithdrawLink = class extends HTMLElement {
    connectedCallback() {
      if (this.dataset.ready) return;
      this.dataset.ready = "1";
      const doc = this.ownerDocument;
      const labels = labelsFor(this.getAttribute("country"), pageLangOf(this));
      const lang = languageOf(this, labels.language);
      const a = h(
        doc,
        "a",
        {
          class: "shopproof shopproof-withdraw-link",
          href: this.getAttribute("href") || "#",
          lang: labelLang(labels.language, lang)
        },
        [labels.withdraw_button]
      );
      this.replaceChildren(a);
    }
  };
  var FIELDS = [
    { key: "name", type: "text", autocomplete: "name", required: true },
    { key: "email", type: "email", autocomplete: "email", required: true },
    { key: "order", type: "text", autocomplete: "off", required: true },
    { key: "orderDate", type: "date", autocomplete: "off", required: false },
    { key: "items", type: "textarea", required: false, hint: "itemsHint" }
  ];
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  function validate(values, lang, given, optional = []) {
    const problems = [];
    for (const f of FIELDS) {
      const v = (values[f.key] || "").trim();
      if (f.required && !v && !optional.includes(f.key)) {
        const field = t(lang, f.key, {}, given);
        problems.push({ key: f.key, message: t(lang, "errRequired", { field }, given) });
      } else if (f.key === "email" && v && !EMAIL.test(v)) {
        problems.push({ key: f.key, message: t(lang, "errEmail", {}, given) });
      }
    }
    return problems;
  }
  var WithdrawalForm = class _WithdrawalForm extends HTMLElement {
    connectedCallback() {
      if (this.dataset.ready) return;
      this.dataset.ready = "1";
      ensureStyles(this.ownerDocument);
      this.text = readJsonChild(this)?.text;
      this.render();
    }
    /** Interface text in this form's language. */
    tr(key, vars) {
      return t(this.uiLang, key, vars, this.text);
    }
    get labels() {
      return labelsFor(this.getAttribute("country"), pageLangOf(this));
    }
    get uiLang() {
      return languageOf(this, this.labels.language);
    }
    render() {
      const doc = this.ownerDocument;
      const lang = this.uiLang;
      const level = Math.min(6, Math.max(1, Number(this.getAttribute("heading-level")) || 2));
      const headingId = uid("withdrawal-heading");
      this.heading = h(doc, `h${level}`, { id: headingId, tabindex: "-1" }, [
        this.tr("withdrawHeading")
      ]);
      this.summary = h(doc, "div", { class: "shopproof-error-summary", role: "alert", hidden: true });
      this.status = h(doc, "p", { class: "shopproof-status", role: "status" });
      this.inputs = {};
      this.errors = {};
      const fields = FIELDS.map((f) => {
        const id = uid(`withdrawal-${f.key}`);
        const errId = `${id}-error`;
        const hintId = f.hint ? `${id}-hint` : void 0;
        const control = h(doc, f.type === "textarea" ? "textarea" : "input", {
          id,
          name: f.key,
          type: f.type === "textarea" ? void 0 : f.type,
          autocomplete: f.autocomplete,
          required: f.required,
          rows: f.type === "textarea" ? "3" : void 0,
          "aria-describedby": hintId
        });
        this.inputs[f.key] = control;
        this.errors[f.key] = h(doc, "span", { id: errId, class: "shopproof-error", hidden: true });
        return h(doc, "div", { class: "shopproof-field" }, [
          h(doc, "label", { for: id }, [
            this.tr(f.key),
            f.required ? h(doc, "span", { "aria-hidden": "true" }, [" *"]) : null
          ]),
          hintId ? h(doc, "span", { id: hintId, class: "shopproof-hint" }, [this.tr(f.hint)]) : null,
          this.errors[f.key],
          control
        ]);
      });
      const trap = h(doc, "div", { hidden: true, "aria-hidden": "true" }, [
        h(doc, "input", { name: "website", tabindex: "-1", autocomplete: "off" })
      ]);
      const labels = this.labels;
      this.button = h(
        doc,
        "button",
        {
          type: "submit",
          class: this.getAttribute("button-class") || void 0,
          lang: labelLang(labels.language, lang)
        },
        [labels.confirm_button]
      );
      const privacyUrl = this.getAttribute("privacy-url") || "";
      let privacy = null;
      if (/^(https?:\/\/|\/(?!\/))/i.test(privacyUrl)) {
        const [before, after = ""] = this.tr("privacyNote").split("{link}");
        privacy = h(doc, "p", { class: "shopproof-privacy" }, [
          before,
          h(doc, "a", { href: privacyUrl }, [this.tr("privacyLink")]),
          after
        ]);
      }
      this.form = h(doc, "form", { novalidate: true, "aria-labelledby": headingId }, [
        ...fields,
        trap,
        privacy,
        this.button
      ]);
      this.form.addEventListener("submit", (event) => {
        event.preventDefault();
        this.submit();
      });
      this.section = h(
        doc,
        "section",
        { class: "shopproof shopproof-withdrawal", "aria-labelledby": headingId },
        [
          this.heading,
          h(doc, "p", {}, [this.tr("withdrawIntro")]),
          this.summary,
          this.form,
          this.status
        ]
      );
      this.replaceChildren(this.section);
      for (const fn of _WithdrawalForm.addons || []) fn(this);
    }
    values() {
      const out = {};
      for (const [key, el] of Object.entries(this.inputs)) out[key] = el.value.trim();
      out.website = this.form.elements.namedItem("website").value;
      return out;
    }
    showProblems(problems) {
      const doc = this.ownerDocument;
      for (const [key, el] of Object.entries(this.inputs)) {
        const problem = problems.find((p) => p.key === key);
        const err = this.errors[key];
        const described = (el.getAttribute("aria-describedby") || "").split(" ").filter((id) => id && id !== err.id);
        if (problem) {
          err.textContent = problem.message;
          err.hidden = false;
          el.setAttribute("aria-invalid", "true");
          described.push(err.id);
        } else {
          err.textContent = "";
          err.hidden = true;
          el.removeAttribute("aria-invalid");
        }
        if (described.length) el.setAttribute("aria-describedby", described.join(" "));
        else el.removeAttribute("aria-describedby");
      }
      if (problems.length === 0) {
        this.summary.hidden = true;
        this.summary.replaceChildren();
        return;
      }
      const list = h(
        doc,
        "ul",
        {},
        problems.map(
          (p) => h(doc, "li", {}, [h(doc, "a", { href: `#${this.inputs[p.key].id}` }, [p.message])])
        )
      );
      this.summary.replaceChildren(h(doc, "p", {}, [this.tr("errorSummary")]), list);
      this.summary.hidden = false;
      this.inputs[problems[0].key].focus();
    }
    async submit() {
      if (this.sending) return;
      const lang = this.uiLang;
      const values = this.values();
      const problems = validate(values, lang, this.text, this.optional);
      this.showProblems(problems);
      if (problems.length) return;
      const action = this.getAttribute("action");
      this.sending = true;
      this.button.disabled = true;
      this.status.textContent = this.tr("sending");
      try {
        if (!action) throw new Error("No action URL");
        const res = await this.ownerDocument.defaultView.fetch(action, {
          method: "POST",
          credentials: "same-origin",
          headers: { "content-type": "application/json", accept: "application/json" },
          body: JSON.stringify({
            ...values,
            ...this.extra,
            country: this.getAttribute("country") || "EU",
            lang
          })
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        this.showReceipt(data, values);
      } catch (error) {
        this.status.textContent = "";
        this.summary.replaceChildren(h(this.ownerDocument, "p", {}, [this.tr("failure")]));
        this.summary.hidden = false;
        this.dispatchEvent(
          new CustomEvent("shopproof:withdrawal-failed", { bubbles: true, detail: { error } })
        );
      } finally {
        this.sending = false;
        this.button.disabled = false;
      }
    }
    showReceipt(data, values) {
      const doc = this.ownerDocument;
      const lang = this.uiLang;
      const received = new Date(data?.receivedAt || Date.now());
      const date = new Intl.DateTimeFormat(lang, { dateStyle: "long" }).format(received);
      const time = new Intl.DateTimeFormat(lang, { timeStyle: "short" }).format(received);
      this.heading.textContent = this.tr("successHeading");
      const noReceipt = data?.receipt === false;
      const parts = [
        h(doc, "p", {}, [
          this.tr(noReceipt ? "successNoReceipt" : "successBody", {
            date,
            time,
            email: values.email
          })
        ])
      ];
      if (data?.reference) {
        parts.push(h(doc, "p", {}, [`${this.tr("reference")}: ${data.reference}`]));
      }
      if (noReceipt) {
        const rows = [...FIELDS, { key: "details" }].filter((f) => values[f.key]).flatMap((f) => [
          h(doc, "dt", {}, [this.tr(f.key)]),
          h(doc, "dd", { class: "shopproof-multiline" }, [values[f.key]])
        ]);
        parts.push(h(doc, "dl", {}, rows));
      }
      this.section.replaceChildren(this.heading, ...parts);
      this.heading.focus();
      this.dispatchEvent(
        new CustomEvent("shopproof:withdrawn", {
          bubbles: true,
          detail: { reference: data?.reference ?? null, receivedAt: received.toISOString() }
        })
      );
    }
  };
  WithdrawalForm.validate = validate;

  // src/index.mjs
  var ELEMENTS = {
    "shopproof-withdraw-link": WithdrawLink,
    "shopproof-withdrawal-form": WithdrawalForm,
    "shopproof-safety-info": SafetyInfo,
    "shopproof-guarantee-notice": GuaranteeNotice
  };
  function define(registry = globalThis.customElements) {
    if (!registry) return;
    for (const [name, cls] of Object.entries(ELEMENTS)) {
      if (!registry.get(name)) registry.define(name, cls);
    }
  }

  // src/order-link.mjs
  var ORDER_LINK_TEXT = {
    en: {
      orderOptional: "Optional if you use the email address from your order.",
      prefilled: "We filled in the details of your order. Please check them before you confirm."
    },
    de: {
      orderOptional: "Optional, wenn Sie die E-Mail-Adresse Ihrer Bestellung angeben.",
      prefilled: "Wir haben die Angaben zu Ihrer Bestellung eingetragen. Bitte pr\xFCfen Sie sie, bevor Sie best\xE4tigen."
    },
    fr: {
      orderOptional: "Facultatif si vous indiquez l'adresse e-mail de votre commande.",
      prefilled: "Nous avons rempli les informations de votre commande. Veuillez les v\xE9rifier avant de confirmer."
    },
    it: {
      orderOptional: "Facoltativo se indichi l'indirizzo email del tuo ordine.",
      prefilled: "Abbiamo inserito i dati del tuo ordine. Controllali prima di confermare."
    },
    nl: {
      orderOptional: "Optioneel als u het e-mailadres van uw bestelling invult.",
      prefilled: "We hebben de gegevens van uw bestelling ingevuld. Controleer ze voordat u bevestigt."
    }
  };
  var PARAMS = ["shopproof_order", "shopproof_key"];
  function text(form, key) {
    return (ORDER_LINK_TEXT[form.uiLang] || ORDER_LINK_TEXT.en)[key];
  }
  function makeOrderOptional(form) {
    const input = form.inputs.order;
    if (!input || form.optional?.includes("order")) return;
    form.optional = [...form.optional || [], "order"];
    input.required = false;
    const label = form.querySelector(`label[for="${input.id}"]`);
    label?.querySelector('[aria-hidden="true"]')?.remove();
    const hintId = uid("withdrawal-order-hint");
    const hint = h(form.ownerDocument, "span", { id: hintId, class: "shopproof-hint" }, [
      text(form, "orderOptional")
    ]);
    label?.after(hint);
    const described = (input.getAttribute("aria-describedby") || "").split(" ").filter(Boolean);
    input.setAttribute("aria-describedby", [hintId, ...described].join(" "));
  }
  async function prefill(form) {
    const win = form.ownerDocument.defaultView;
    const endpoint = form.getAttribute("prefill-url");
    if (!endpoint || !win) return;
    const page = new URL(win.location.href);
    const [order, key] = PARAMS.map((p) => page.searchParams.get(p) || "");
    if (!order || !key) return;
    for (const p of PARAMS) page.searchParams.delete(p);
    win.history?.replaceState?.(win.history.state, "", page.href);
    let data;
    try {
      const url = new URL(endpoint, page.href);
      url.searchParams.set("order", order);
      url.searchParams.set("key", key);
      const res = await win.fetch(url.href, {
        credentials: "same-origin",
        headers: { accept: "application/json" }
      });
      if (!res.ok) return;
      data = await res.json();
    } catch {
      return;
    }
    if (!data || typeof data.token !== "string") return;
    if (!form.form?.isConnected) return;
    for (const key2 of ["name", "email", "order", "orderDate"]) {
      const input = form.inputs[key2];
      if (input && !input.value && typeof data[key2] === "string") input.value = data[key2];
    }
    form.extra = { ...form.extra, orderToken: data.token };
    form.orderToken = data.token;
    form.form.before(
      h(form.ownerDocument, "p", { class: "shopproof-prefilled" }, [text(form, "prefilled")])
    );
    for (const key2 of ["order", "email"]) {
      const input = form.inputs[key2];
      input?.dispatchEvent(new win.Event("input", { bubbles: true }));
      input?.dispatchEvent(new win.Event("change", { bubbles: true }));
    }
    form.dispatchEvent(new win.CustomEvent("shopproof:prefilled", { bubbles: true }));
  }
  function orderLink(form) {
    if (form.hasAttribute("order-optional")) makeOrderOptional(form);
    form.prefilled = prefill(form);
  }
  var _a;
  ((_a = WithdrawalForm).addons || (_a.addons = [])).push(orderLink);

  // src/picker.mjs
  var EMAIL2 = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  function safeUrl(url) {
    return typeof url === "string" && /^(https?:\/\/|\/(?!\/))/i.test(url) ? url : "";
  }
  var PICKER_CSS = `
:where(.shopproof .shopproof-picker) { border: 0; padding: 0; margin-inline: 0; min-inline-size: 0; }
:where(.shopproof .shopproof-picker legend) { padding: 0; }
:where(.shopproof .shopproof-picker ul) { list-style: none; padding: 0; margin: 0.5rem 0 0; }
:where(.shopproof .shopproof-pick) { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem 0.75rem; margin-block: 0 0.75rem; }
:where(.shopproof .shopproof-pick > label:first-of-type) { display: flex; align-items: center; gap: 0.75rem; flex: 1 1 12rem; cursor: pointer; }
:where(.shopproof .shopproof-pick input[type="checkbox"]) { inline-size: 1.5rem; block-size: 1.5rem; min-block-size: 0; margin: 0; flex: none; }
:where(.shopproof .shopproof-pick img) { inline-size: 4rem; block-size: 4rem; object-fit: cover; flex: none; }
:where(.shopproof .shopproof-pick-excluded) { flex-basis: 100%; }
:where(.shopproof .shopproof-pick-qty) { display: flex; align-items: center; gap: 0.5rem; }
:where(.shopproof .shopproof-pick-qty label) { display: inline; }
:where(.shopproof .shopproof-pick select) { font: inherit; min-block-size: 2.75rem; }
`;
  function ensurePickerStyles(doc) {
    if (doc.getElementById("shopproof-picker-css")) return;
    const style = doc.createElement("style");
    style.id = "shopproof-picker-css";
    style.textContent = PICKER_CSS;
    doc.head.append(style);
  }
  function itemsText(rows) {
    return rows.filter((r) => r.picked > 0).map((r) => `${r.picked} x ${r.name}`).join("\n");
  }
  function readItems(data) {
    const list = data && typeof data === "object" ? data.items : null;
    if (!Array.isArray(list)) return null;
    const items = list.filter((i) => i && typeof i.name === "string" && i.name.trim()).map((i) => ({
      id: String(i.id ?? ""),
      name: i.name.trim(),
      quantity: Math.max(1, Math.floor(Number(i.quantity)) || 1),
      image: safeUrl(i.image),
      // The shop excludes this item from withdrawal (for example custom-made goods). It stays in
      // the list, marked, so the customer sees why and can still tick it.
      ...i.excluded === true ? { excluded: true } : {}
    }));
    return items.length ? items : null;
  }
  function attachPicker(form) {
    const url = form.getAttribute("items-url");
    const { order, email, items } = form.inputs || {};
    if (!url || !order || !email || !items) return;
    const doc = form.ownerDocument;
    const field = items.closest(".shopproof-field");
    if (!field) return;
    ensurePickerStyles(doc);
    const status = h(doc, "p", { class: "shopproof-picker-status", role: "status" });
    field.before(status);
    let box = null;
    let last = "";
    let seq = 0;
    let filled = false;
    const hide = () => {
      box?.remove();
      box = null;
      field.hidden = false;
      if (filled) items.value = "";
      filled = false;
    };
    const show = (list, note) => {
      hide();
      const rows = list.map((item) => ({ ...item, picked: 0 }));
      const sync = () => {
        items.value = itemsText(rows);
        filled = true;
      };
      const hintId = uid("picker-hint");
      const entries = rows.map((row) => {
        const id = uid("pick");
        const nameId = `${id}-name`;
        const excludedId = row.excluded ? `${id}-excluded` : void 0;
        const check = h(doc, "input", {
          type: "checkbox",
          id,
          value: row.id,
          "aria-describedby": excludedId
        });
        let qty = null;
        check.addEventListener("change", () => {
          row.picked = check.checked ? Number(qty?.value || row.quantity) : 0;
          if (qty) qty.disabled = !check.checked;
          sync();
        });
        const parts = [
          check,
          h(doc, "label", { for: id }, [
            row.image ? h(doc, "img", { src: row.image, alt: "", loading: "lazy" }) : null,
            h(doc, "span", { id: nameId }, [
              row.quantity > 1 ? `${row.quantity} x ${row.name}` : row.name
            ])
          ])
        ];
        if (excludedId) {
          parts.push(
            h(doc, "span", { id: excludedId, class: "shopproof-hint shopproof-pick-excluded" }, [
              `${form.tr("pickerExcluded")} ${note || ""}`.trim()
            ])
          );
        }
        if (row.quantity > 1) {
          const qid = uid("pick-qty");
          qty = h(
            doc,
            "select",
            { id: qid, disabled: true, "aria-describedby": nameId },
            Array.from(
              { length: row.quantity },
              (_, n) => h(doc, "option", { value: String(n + 1), selected: n + 1 === row.quantity }, [
                String(n + 1)
              ])
            )
          );
          qty.addEventListener("change", () => {
            row.picked = check.checked ? Number(qty.value) : 0;
            sync();
          });
          parts.push(
            h(doc, "span", { class: "shopproof-pick-qty" }, [
              h(doc, "label", { for: qid }, [form.tr("quantity")]),
              qty
            ])
          );
        }
        return h(doc, "li", { class: "shopproof-pick" }, parts);
      });
      box = h(
        doc,
        "fieldset",
        { class: "shopproof-field shopproof-picker", "aria-describedby": hintId },
        [
          h(doc, "legend", {}, [form.tr("items")]),
          h(doc, "span", { id: hintId, class: "shopproof-hint" }, [form.tr("pickerHint")]),
          h(doc, "ul", { role: "list" }, entries)
        ]
      );
      field.hidden = true;
      items.value = "";
      filled = true;
      field.before(box);
    };
    const lookup = async () => {
      const o = order.value.trim();
      const e = email.value.trim();
      const token = typeof form.orderToken === "string" ? form.orderToken : "";
      if (!token && (!o || !EMAIL2.test(e))) return;
      const key = `${o}
${e}
${token}`;
      if (key === last) return;
      last = key;
      const mine = ++seq;
      status.textContent = form.tr("pickerLooking");
      let list = null;
      let note = "";
      try {
        const res = await doc.defaultView.fetch(url, {
          method: "POST",
          credentials: "same-origin",
          headers: { "content-type": "application/json", accept: "application/json" },
          body: JSON.stringify({ order: o, email: e, orderToken: token })
        });
        if (res.ok) {
          const data = await res.json();
          list = readItems(data);
          note = typeof data?.excludedNote === "string" ? data.excludedNote.trim() : "";
        }
      } catch {
        list = null;
      }
      if (mine !== seq) return;
      if (list) {
        show(list, note);
        status.textContent = form.tr("pickerFound");
      } else if (token) {
        form.orderToken = "";
        if (form.extra) delete form.extra.orderToken;
        if (o && EMAIL2.test(e)) {
          last = "";
          lookup();
        } else {
          hide();
          status.textContent = form.tr("pickerNone");
        }
      } else {
        hide();
        status.textContent = form.tr("pickerNone");
      }
    };
    order.addEventListener("change", lookup);
    email.addEventListener("change", lookup);
    form.lookupItems = lookup;
    if (order.value.trim() || form.orderToken) lookup();
  }
  var _a2;
  ((_a2 = WithdrawalForm).addons || (_a2.addons = [])).push(attachPicker);

  // src/form-options-core.mjs
  function addDetails(form) {
    const doc = form.ownerDocument;
    const anchor = form.inputs.items?.closest(".shopproof-field");
    if (!anchor || form.inputs.details) return;
    const id = uid("withdrawal-details");
    const hintId = `${id}-hint`;
    const control = h(doc, "textarea", {
      id,
      name: "details",
      rows: "3",
      "aria-describedby": hintId
    });
    form.inputs.details = control;
    form.errors.details = h(doc, "span", {
      id: `${id}-error`,
      class: "shopproof-error",
      hidden: true
    });
    anchor.after(
      h(doc, "div", { class: "shopproof-field" }, [
        h(doc, "label", { for: id }, [form.tr("details")]),
        h(doc, "span", { id: hintId, class: "shopproof-hint" }, [form.tr("detailsHint")]),
        form.errors.details,
        control
      ])
    );
  }
  function problemsWith(form) {
    const values = form.values();
    const own = form.constructor.validate(values, form.uiLang, form.text, form.optional);
    const extra = (form.required || []).filter((key) => !(values[key] || "").trim() && !own.some((p) => p.key === key)).map((key) => ({
      key,
      message: form.tr("errRequired", { field: form.tr(key) })
    }));
    const keys = Object.keys(form.inputs);
    return [...own, ...extra].sort((a, b) => keys.indexOf(a.key) - keys.indexOf(b.key));
  }
  function markRequired(form, key) {
    const input = form.inputs[key];
    if (!input) return;
    form.required = [.../* @__PURE__ */ new Set([...form.required || [], key])];
    input.required = true;
    const label = form.querySelector(`label[for="${input.id}"]`);
    if (label && !label.querySelector('[aria-hidden="true"]')) {
      label.append(h(form.ownerDocument, "span", { "aria-hidden": "true" }, [" *"]));
    }
  }
  function confirmLabel(form) {
    const text2 = (form.getAttribute("confirm-label") || "").trim();
    if (!text2 || !form.button) return;
    form.button.textContent = text2;
    const lang = (form.getAttribute("label-lang") || "").trim().toLowerCase();
    if (lang && lang !== form.uiLang) form.button.setAttribute("lang", lang);
    else form.button.removeAttribute("lang");
  }
  function orderOptional(form) {
    const input = form.inputs.order;
    if (!input || form.optional?.includes("order")) return;
    form.optional = [...form.optional || [], "order"];
    input.required = false;
    const label = form.querySelector(`label[for="${input.id}"]`);
    label?.querySelector('[aria-hidden="true"]')?.remove();
    const hintId = uid("withdrawal-order-hint");
    label?.after(
      h(form.ownerDocument, "span", { id: hintId, class: "shopproof-hint" }, [
        form.tr("orderOptional")
      ])
    );
    const described = (input.getAttribute("aria-describedby") || "").split(" ").filter(Boolean);
    input.setAttribute("aria-describedby", [hintId, ...described].join(" "));
  }
  function notes(form) {
    const doc = form.ownerDocument;
    const out = [];
    const days = Math.floor(Number(form.getAttribute("withdrawal-days")));
    if (days > 14)
      out.push(h(doc, "p", { class: "shopproof-period" }, [form.tr("periodNote", { days })]));
    const own = (form.getAttribute("exclusion-note") || "").trim();
    const list = (form.getAttribute("excluded") || "").trim();
    if (own || list) {
      out.push(
        h(doc, "p", { class: "shopproof-exclusions" }, [own || form.tr("exclusionNote", { list })])
      );
    }
    if (out.length) form.heading?.nextElementSibling?.after(...out);
  }
  function formOptions(form) {
    if (form.dataset.shopproofOptions) return;
    form.dataset.shopproofOptions = "1";
    confirmLabel(form);
    if (form.hasAttribute("order-optional")) orderOptional(form);
    if (form.hasAttribute("details-field")) addDetails(form);
    const required = (form.getAttribute("required-fields") || "").split(/\s+/).filter(Boolean);
    for (const key of required) markRequired(form, key);
    if (form.required?.length) {
      form.section.addEventListener(
        "submit",
        (event) => {
          const problems = problemsWith(form);
          if (!problems.some((p) => form.required.includes(p.key))) return;
          event.preventDefault();
          event.stopPropagation();
          form.showProblems(problems);
        },
        true
      );
    }
    notes(form);
  }

  // src/form-options.mjs
  var _a3;
  ((_a3 = WithdrawalForm).addons || (_a3.addons = [])).push(formOptions);

  // src/auto.mjs
  define();
})();
