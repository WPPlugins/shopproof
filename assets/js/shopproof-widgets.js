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

  // ../rules/languages/withdrawal-labels-languages.json
  var withdrawal_labels_languages_default = {
    _note: "The wording of Directive (EU) 2023/2673, Article 11a(1) and (3), in each official EU language, as published on EUR-Lex. Used only for a page in a language that has no reviewed national wording in withdrawal-labels.json; a country's own reviewed wording always comes first. Change only through a reviewed rules update.",
    languages: {
      bg: {
        withdraw_button: "\u043E\u0442\u043A\u0430\u0436\u0435\u0442\u0435 \u0441\u0435 \u043E\u0442 \u0434\u043E\u0433\u043E\u0432\u043E\u0440\u0430 \u0442\u0443\u043A",
        confirm_button: "\u043F\u043E\u0442\u0432\u044A\u0440\u0436\u0434\u0430\u0432\u0430\u043C \u043E\u0442\u043A\u0430\u0437\u0430",
        source: "https://eur-lex.europa.eu/legal-content/BG/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      cs: {
        withdraw_button: "zde odstoupit od smlouvy",
        confirm_button: "potvrdit odstoupen\xED od smlouvy",
        source: "https://eur-lex.europa.eu/legal-content/CS/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      da: {
        withdraw_button: "Fortryd aftale",
        confirm_button: "Bekr\xE6ft fortrydelse",
        source: "https://eur-lex.europa.eu/legal-content/DA/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      de: {
        withdraw_button: "Vertrag widerrufen",
        confirm_button: "Widerruf best\xE4tigen",
        source: "https://eur-lex.europa.eu/legal-content/DE/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      el: {
        withdraw_button: "\u03A0\u03B1\u03C4\u03AE\u03C3\u03C4\u03B5 \u03B5\u03B4\u03CE \u03B3\u03B9\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7",
        confirm_button: "\u03B5\u03C0\u03B9\u03B2\u03B5\u03B2\u03B1\u03AF\u03C9\u03C3\u03B7 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7\u03C2",
        source: "https://eur-lex.europa.eu/legal-content/EL/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      en: {
        withdraw_button: "withdraw from contract here",
        confirm_button: "confirm withdrawal",
        source: "https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      es: {
        withdraw_button: "desistir del contrato aqu\xED",
        confirm_button: "confirmar desistimiento",
        source: "https://eur-lex.europa.eu/legal-content/ES/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      et: {
        withdraw_button: "Taganen lepingust",
        confirm_button: "Kinnitan taganemise",
        source: "https://eur-lex.europa.eu/legal-content/ET/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      fi: {
        withdraw_button: "Peruuta sopimus t\xE4st\xE4",
        confirm_button: "Vahvista peruuttaminen",
        source: "https://eur-lex.europa.eu/legal-content/FI/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      fr: {
        withdraw_button: "renoncer au contrat ici",
        confirm_button: "confirmer la r\xE9tractation",
        source: "https://eur-lex.europa.eu/legal-content/FR/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      ga: {
        withdraw_button: "tarraing siar \xF3n gconradh anseo",
        confirm_button: "dearbhaigh an tarraingt siar",
        source: "https://eur-lex.europa.eu/legal-content/GA/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      hr: {
        withdraw_button: "odustati od ugovora",
        confirm_button: "potvrditi odustajanje",
        source: "https://eur-lex.europa.eu/legal-content/HR/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      hu: {
        withdraw_button: "el\xE1ll\xE1s a szerz\u0151d\xE9st\u0151l",
        confirm_button: "el\xE1ll\xE1s meger\u0151s\xEDt\xE9se",
        source: "https://eur-lex.europa.eu/legal-content/HU/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      it: {
        withdraw_button: "recedere dal contratto qui",
        confirm_button: "conferma recesso",
        source: "https://eur-lex.europa.eu/legal-content/IT/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      lt: {
        withdraw_button: "atsisakyti sutarties \u010Dia",
        confirm_button: "patvirtinti sutarties atsisakym\u0105",
        source: "https://eur-lex.europa.eu/legal-content/LT/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      lv: {
        withdraw_button: "Atteikties no l\u012Bguma",
        confirm_button: "Apstiprin\u0101t atteikumu",
        source: "https://eur-lex.europa.eu/legal-content/LV/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      mt: {
        withdraw_button: "irtira mill-kuntratt hawnhekk",
        confirm_button: "ikkonferma r-re\u010Bess",
        source: "https://eur-lex.europa.eu/legal-content/MT/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      nl: {
        withdraw_button: "hier de overeenkomst herroepen",
        confirm_button: "herroeping bevestigen",
        source: "https://eur-lex.europa.eu/legal-content/NL/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      pl: {
        withdraw_button: "odst\u0105p od umowy tutaj",
        confirm_button: "potwierd\u017A odst\u0105pienie od umowy",
        source: "https://eur-lex.europa.eu/legal-content/PL/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      pt: {
        withdraw_button: "retrate-se do contrato aqui",
        confirm_button: "confirmar retrata\xE7\xE3o",
        source: "https://eur-lex.europa.eu/legal-content/PT/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      ro: {
        withdraw_button: "retrage\u021Bi-v\u0103 din contract aici",
        confirm_button: "confirma\u021Bi retragerea",
        source: "https://eur-lex.europa.eu/legal-content/RO/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      sk: {
        withdraw_button: "odst\xFApi\u0165 od zmluvy tu",
        confirm_button: "potvrdi\u0165 odst\xFApenie od zmluvy",
        source: "https://eur-lex.europa.eu/legal-content/SK/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      sl: {
        withdraw_button: "kliknite tukaj za odstop od pogodbe",
        confirm_button: "potrdi odstop od pogodbe",
        source: "https://eur-lex.europa.eu/legal-content/SL/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      },
      sv: {
        withdraw_button: "\xE5ngra avtalet h\xE4r",
        confirm_button: "bekr\xE4fta fr\xE5ntr\xE4de",
        source: "https://eur-lex.europa.eu/legal-content/SV/TXT/?uri=CELEX:32023L2673",
        confidence: "high"
      }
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
      lawNote: "You can withdraw within {days} days of receiving your order.",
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
      precautions: "Precautionary statements",
      dataInfo: "Data this product collects",
      dataInfoLink: "Data information from the manufacturer"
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
      lawNote: "Sie k\xF6nnen innerhalb von {days} Tagen ab Erhalt Ihrer Bestellung widerrufen.",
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
      precautions: "Sicherheitshinweise",
      dataInfo: "Daten, die dieses Produkt erfasst",
      dataInfoLink: "Dateninformationen des Herstellers"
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
      lawNote: "Vous pouvez vous r\xE9tracter dans un d\xE9lai de {days} jours \xE0 compter de la r\xE9ception de votre commande.",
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
      precautions: "Conseils de prudence",
      dataInfo: "Donn\xE9es collect\xE9es par ce produit",
      dataInfoLink: "Informations du fabricant sur les donn\xE9es"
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
      lawNote: "Puoi recedere entro {days} giorni dal ricevimento dell'ordine.",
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
      precautions: "Consigli di prudenza",
      dataInfo: "Dati raccolti da questo prodotto",
      dataInfoLink: "Informazioni del produttore sui dati"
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
      lawNote: "U kunt de overeenkomst binnen {days} dagen na ontvangst van uw bestelling ontbinden.",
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
      precautions: "Veiligheidsaanbevelingen",
      dataInfo: "Gegevens die dit product verzamelt",
      dataInfoLink: "Gegevensinformatie van de fabrikant"
    }
  };

  // src/i18n.mjs
  var LABELS = withdrawal_labels_default.labels;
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

  // src/text-eu.mjs
  var TEXT_EU = {
    bg: {
      withdrawHeading: "\u041E\u0442\u043A\u0430\u0437 \u043E\u0442 \u0434\u043E\u0433\u043E\u0432\u043E\u0440\u0430",
      withdrawIntro: "\u0418\u0437\u043F\u043E\u043B\u0437\u0432\u0430\u0439\u0442\u0435 \u0442\u043E\u0437\u0438 \u0444\u043E\u0440\u043C\u0443\u043B\u044F\u0440, \u0437\u0430 \u0434\u0430 \u0441\u0435 \u043E\u0442\u043A\u0430\u0436\u0435\u0442\u0435 \u043E\u0442 \u043F\u043E\u043A\u0443\u043F\u043A\u0430\u0442\u0430 \u0441\u0438. \u041D\u0435 \u0435 \u043D\u0435\u043E\u0431\u0445\u043E\u0434\u0438\u043C\u043E \u0434\u0430 \u043F\u043E\u0441\u043E\u0447\u0432\u0430\u0442\u0435 \u043F\u0440\u0438\u0447\u0438\u043D\u0430. \u041F\u043E\u043B\u0435\u0442\u0430\u0442\u0430, \u043E\u0442\u0431\u0435\u043B\u044F\u0437\u0430\u043D\u0438 \u0441 *, \u0441\u0430 \u0437\u0430\u0434\u044A\u043B\u0436\u0438\u0442\u0435\u043B\u043D\u0438.",
      name: "\u0418\u043C\u0435",
      email: "\u0418\u043C\u0435\u0439\u043B \u0430\u0434\u0440\u0435\u0441",
      order: "\u041D\u043E\u043C\u0435\u0440 \u043D\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430\u0442\u0430",
      orderDate: "\u0414\u0430\u0442\u0430 \u043D\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430\u0442\u0430",
      items: "\u0410\u0440\u0442\u0438\u043A\u0443\u043B\u0438, \u043A\u043E\u0438\u0442\u043E \u0432\u0440\u044A\u0449\u0430\u0442\u0435",
      itemsHint: "\u041E\u0441\u0442\u0430\u0432\u0435\u0442\u0435 \u043F\u0440\u0430\u0437\u043D\u043E, \u0437\u0430 \u0434\u0430 \u0441\u0435 \u043E\u0442\u043A\u0430\u0436\u0435\u0442\u0435 \u043E\u0442 \u0446\u044F\u043B\u0430\u0442\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430.",
      errorSummary: "\u041C\u043E\u043B\u044F, \u043A\u043E\u0440\u0438\u0433\u0438\u0440\u0430\u0439\u0442\u0435 \u0441\u043B\u0435\u0434\u043D\u043E\u0442\u043E:",
      errRequired: "{field}: \u043C\u043E\u043B\u044F, \u043F\u043E\u043F\u044A\u043B\u043D\u0435\u0442\u0435 \u0442\u043E\u0432\u0430 \u043F\u043E\u043B\u0435.",
      errEmail: "\u0412\u044A\u0432\u0435\u0434\u0435\u0442\u0435 \u0432\u0430\u043B\u0438\u0434\u0435\u043D \u0438\u043C\u0435\u0439\u043B \u0430\u0434\u0440\u0435\u0441.",
      sending: "\u0418\u0437\u043F\u0440\u0430\u0449\u0430\u043D\u0435...",
      successHeading: "\u041F\u043E\u043B\u0443\u0447\u0438\u0445\u043C\u0435 \u0412\u0430\u0448\u0438\u044F \u043E\u0442\u043A\u0430\u0437",
      successBody: "\u041F\u043E\u043B\u0443\u0447\u0438\u0445\u043C\u0435 \u0412\u0430\u0448\u0438\u044F \u043E\u0442\u043A\u0430\u0437 \u043D\u0430 {date} \u0432 {time} \u0438 \u0438\u0437\u043F\u0440\u0430\u0442\u0438\u0445\u043C\u0435 \u043F\u043E\u0442\u0432\u044A\u0440\u0436\u0434\u0435\u043D\u0438\u0435 \u043D\u0430 {email}. \u041C\u0430\u0433\u0430\u0437\u0438\u043D\u044A\u0442 \u0449\u0435 \u0433\u043E \u043F\u0440\u0435\u0433\u043B\u0435\u0434\u0430 \u0438 \u0449\u0435 \u0441\u0435 \u0441\u0432\u044A\u0440\u0436\u0435 \u0441 \u0412\u0430\u0441 \u043E\u0442\u043D\u043E\u0441\u043D\u043E \u0441\u043B\u0435\u0434\u0432\u0430\u0449\u0438\u0442\u0435 \u0441\u0442\u044A\u043F\u043A\u0438.",
      successNoReceipt: "\u041F\u043E\u043B\u0443\u0447\u0438\u0445\u043C\u0435 \u0412\u0430\u0448\u0438\u044F \u043E\u0442\u043A\u0430\u0437 \u043D\u0430 {date} \u0432 {time}, \u043D\u043E \u043D\u0435 \u0443\u0441\u043F\u044F\u0445\u043C\u0435 \u0434\u0430 \u0438\u0437\u043F\u0440\u0430\u0442\u0438\u043C \u043F\u043E\u0442\u0432\u044A\u0440\u0436\u0434\u0435\u043D\u0438\u0435 \u043D\u0430 {email}. \u041C\u043E\u043B\u044F, \u0437\u0430\u043F\u0430\u0437\u0435\u0442\u0435 \u0438\u043B\u0438 \u043E\u0442\u043F\u0435\u0447\u0430\u0442\u0430\u0439\u0442\u0435 \u0442\u0430\u0437\u0438 \u0441\u0442\u0440\u0430\u043D\u0438\u0446\u0430 \u0441\u0435\u0433\u0430: \u0442\u044F \u0435 \u0412\u0430\u0448\u0435\u0442\u043E \u043F\u043E\u0442\u0432\u044A\u0440\u0436\u0434\u0435\u043D\u0438\u0435 \u0438 \u043F\u043E\u043A\u0430\u0437\u0432\u0430 \u0438\u0437\u043F\u0440\u0430\u0442\u0435\u043D\u0438\u0442\u0435 \u043E\u0442 \u0412\u0430\u0441 \u0434\u0430\u043D\u043D\u0438. \u041C\u0430\u0433\u0430\u0437\u0438\u043D\u044A\u0442 \u0449\u0435 \u043F\u0440\u0435\u0433\u043B\u0435\u0434\u0430 \u043E\u0442\u043A\u0430\u0437\u0430 \u0412\u0438 \u0438 \u0449\u0435 \u0441\u0435 \u0441\u0432\u044A\u0440\u0436\u0435 \u0441 \u0412\u0430\u0441 \u043E\u0442\u043D\u043E\u0441\u043D\u043E \u0441\u043B\u0435\u0434\u0432\u0430\u0449\u0438\u0442\u0435 \u0441\u0442\u044A\u043F\u043A\u0438.",
      reference: "\u0420\u0435\u0444\u0435\u0440\u0435\u043D\u0442\u0435\u043D \u043D\u043E\u043C\u0435\u0440",
      failure: "\u041E\u0442\u043A\u0430\u0437\u044A\u0442 \u0412\u0438 \u043D\u0435 \u043C\u043E\u0436\u0430 \u0434\u0430 \u0431\u044A\u0434\u0435 \u0438\u0437\u043F\u0440\u0430\u0442\u0435\u043D. \u041E\u043F\u0438\u0442\u0430\u0439\u0442\u0435 \u043E\u0442\u043D\u043E\u0432\u043E \u0438\u043B\u0438 \u0441\u0435 \u0441\u0432\u044A\u0440\u0436\u0435\u0442\u0435 \u0434\u0438\u0440\u0435\u043A\u0442\u043D\u043E \u0441 \u043C\u0430\u0433\u0430\u0437\u0438\u043D\u0430.",
      pickerLooking: "\u0422\u044A\u0440\u0441\u0438\u043C \u0430\u0440\u0442\u0438\u043A\u0443\u043B\u0438\u0442\u0435 \u043E\u0442 \u0412\u0430\u0448\u0430\u0442\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430...",
      pickerFound: "\u0410\u0440\u0442\u0438\u043A\u0443\u043B\u0438\u0442\u0435 \u043E\u0442 \u0412\u0430\u0448\u0430\u0442\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430 \u0441\u0430 \u043F\u043E\u0441\u043E\u0447\u0435\u043D\u0438 \u043F\u043E-\u0434\u043E\u043B\u0443.",
      pickerNone: "\u041D\u0435 \u0443\u0441\u043F\u044F\u0445\u043C\u0435 \u0434\u0430 \u043F\u043E\u043A\u0430\u0436\u0435\u043C \u0430\u0440\u0442\u0438\u043A\u0443\u043B\u0438\u0442\u0435 \u043E\u0442 \u0442\u0430\u0437\u0438 \u043F\u043E\u0440\u044A\u0447\u043A\u0430. \u041E\u043F\u0438\u0448\u0435\u0442\u0435 \u0433\u0438 \u043F\u043E-\u0434\u043E\u043B\u0443 \u0438\u043B\u0438 \u043E\u0441\u0442\u0430\u0432\u0435\u0442\u0435 \u043F\u043E\u043B\u0435\u0442\u043E \u043F\u0440\u0430\u0437\u043D\u043E \u0437\u0430 \u0446\u044F\u043B\u0430\u0442\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430.",
      pickerHint: "\u041E\u0442\u0431\u0435\u043B\u0435\u0436\u0435\u0442\u0435 \u0430\u0440\u0442\u0438\u043A\u0443\u043B\u0438\u0442\u0435, \u043A\u043E\u0438\u0442\u043E \u0432\u0440\u044A\u0449\u0430\u0442\u0435. \u041D\u0435 \u043E\u0442\u0431\u0435\u043B\u044F\u0437\u0432\u0430\u0439\u0442\u0435 \u043D\u0438\u0449\u043E, \u0437\u0430 \u0434\u0430 \u0441\u0435 \u043E\u0442\u043A\u0430\u0436\u0435\u0442\u0435 \u043E\u0442 \u0446\u044F\u043B\u0430\u0442\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430.",
      quantity: "\u041A\u043E\u043B\u0438\u0447\u0435\u0441\u0442\u0432\u043E",
      pickerExcluded: "\u0418\u0437\u043A\u043B\u044E\u0447\u0435\u043D \u043E\u0442 \u043C\u0430\u0433\u0430\u0437\u0438\u043D\u0430 \u043E\u0442 \u043F\u0440\u0430\u0432\u043E\u0442\u043E \u043D\u0430 \u043E\u0442\u043A\u0430\u0437.",
      details: "\u0414\u043E\u043F\u044A\u043B\u043D\u0438\u0442\u0435\u043B\u043D\u0430 \u0438\u043D\u0444\u043E\u0440\u043C\u0430\u0446\u0438\u044F",
      detailsHint: "\u0412\u0441\u0438\u0447\u043A\u043E \u0434\u0440\u0443\u0433\u043E, \u043A\u043E\u0435\u0442\u043E \u0438\u0441\u043A\u0430\u0442\u0435 \u0434\u0430 \u0441\u044A\u043E\u0431\u0449\u0438\u0442\u0435 \u043D\u0430 \u043C\u0430\u0433\u0430\u0437\u0438\u043D\u0430. \u041D\u0435 \u0435 \u043D\u0435\u043E\u0431\u0445\u043E\u0434\u0438\u043C\u043E \u0434\u0430 \u043E\u0431\u043E\u0441\u043D\u043E\u0432\u0430\u0432\u0430\u0442\u0435 \u043E\u0442\u043A\u0430\u0437\u0430 \u0441\u0438.",
      periodNote: "\u0422\u043E\u0437\u0438 \u043C\u0430\u0433\u0430\u0437\u0438\u043D \u0412\u0438 \u0434\u0430\u0432\u0430 {days} \u0434\u043D\u0438 \u043E\u0442 \u043F\u043E\u043B\u0443\u0447\u0430\u0432\u0430\u043D\u0435\u0442\u043E \u043D\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430\u0442\u0430, \u0437\u0430 \u0434\u0430 \u0441\u0435 \u043E\u0442\u043A\u0430\u0436\u0435\u0442\u0435.",
      lawNote: "\u041C\u043E\u0436\u0435\u0442\u0435 \u0434\u0430 \u0441\u0435 \u043E\u0442\u043A\u0430\u0436\u0435\u0442\u0435 \u0432 \u0441\u0440\u043E\u043A \u043E\u0442 {days} \u0434\u043D\u0438 \u043E\u0442 \u043F\u043E\u043B\u0443\u0447\u0430\u0432\u0430\u043D\u0435\u0442\u043E \u043D\u0430 \u043F\u043E\u0440\u044A\u0447\u043A\u0430\u0442\u0430.",
      orderOptional: "\u041F\u043E \u0438\u0437\u0431\u043E\u0440, \u0430\u043A\u043E \u0438\u0437\u043F\u043E\u043B\u0437\u0432\u0430\u0442\u0435 \u0438\u043C\u0435\u0439\u043B \u0430\u0434\u0440\u0435\u0441\u0430 \u043E\u0442 \u043F\u043E\u0440\u044A\u0447\u043A\u0430\u0442\u0430.",
      exclusionNote: "\u0422\u043E\u0437\u0438 \u043C\u0430\u0433\u0430\u0437\u0438\u043D \u0438\u0437\u043A\u043B\u044E\u0447\u0432\u0430 \u043D\u044F\u043A\u043E\u0438 \u0430\u0440\u0442\u0438\u043A\u0443\u043B\u0438 \u043E\u0442 \u043F\u0440\u0430\u0432\u043E\u0442\u043E \u043D\u0430 \u043E\u0442\u043A\u0430\u0437: {list}. \u0410\u043A\u043E \u0441\u043C\u044F\u0442\u0430\u0442\u0435, \u0447\u0435 \u0442\u043E\u0432\u0430 \u043D\u0435 \u0441\u0435 \u043E\u0442\u043D\u0430\u0441\u044F \u0437\u0430 \u0412\u0430\u0448\u0438\u044F \u0430\u0440\u0442\u0438\u043A\u0443\u043B, \u0432\u0441\u0435 \u043F\u0430\u043A \u043C\u043E\u0436\u0435\u0442\u0435 \u0434\u0430 \u0438\u0437\u043F\u0440\u0430\u0442\u0438\u0442\u0435 \u043E\u0442\u043A\u0430\u0437\u0430 \u0441\u0438 \u0438 \u043C\u0430\u0433\u0430\u0437\u0438\u043D\u044A\u0442 \u0449\u0435 \u0433\u043E \u043F\u0440\u0435\u0433\u043B\u0435\u0434\u0430.",
      privacyNote: "\u041C\u043E\u043B\u044F, \u0432\u0438\u0436\u0442\u0435 \u043D\u0430\u0448\u0435\u0442\u043E {link}.",
      privacyLink: "\u0443\u0432\u0435\u0434\u043E\u043C\u043B\u0435\u043D\u0438\u0435 \u0437\u0430 \u043F\u043E\u0432\u0435\u0440\u0438\u0442\u0435\u043B\u043D\u043E\u0441\u0442",
      safetyHeading: "\u0418\u043D\u0444\u043E\u0440\u043C\u0430\u0446\u0438\u044F \u0437\u0430 \u0431\u0435\u0437\u043E\u043F\u0430\u0441\u043D\u043E\u0441\u0442\u0442\u0430 \u043D\u0430 \u043F\u0440\u043E\u0434\u0443\u043A\u0442\u0430",
      manufacturer: "\u041F\u0440\u043E\u0438\u0437\u0432\u043E\u0434\u0438\u0442\u0435\u043B",
      responsiblePerson: "\u041E\u0442\u0433\u043E\u0432\u043E\u0440\u043D\u043E \u043B\u0438\u0446\u0435 \u0432 \u0415\u0421",
      identifiers: "\u0418\u0434\u0435\u043D\u0442\u0438\u0444\u0438\u043A\u0430\u0446\u0438\u044F \u043D\u0430 \u043F\u0440\u043E\u0434\u0443\u043A\u0442\u0430",
      warnings: "\u041F\u0440\u0435\u0434\u0443\u043F\u0440\u0435\u0436\u0434\u0435\u043D\u0438\u044F \u0438 \u0438\u043D\u0444\u043E\u0440\u043C\u0430\u0446\u0438\u044F \u0437\u0430 \u0431\u0435\u0437\u043E\u043F\u0430\u0441\u043D\u043E\u0441\u0442",
      safetySummary: "\u0411\u0435\u0437\u043E\u043F\u0430\u0441\u043D\u043E\u0441\u0442 \u043D\u0430 \u043F\u0440\u043E\u0434\u0443\u043A\u0442\u0430 (\u043F\u0440\u043E\u0438\u0437\u0432\u043E\u0434\u0438\u0442\u0435\u043B: {name})",
      hazardHeading: "\u0415\u0442\u0438\u043A\u0435\u0442\u0438\u0440\u0430\u043D\u0435 \u0437\u0430 \u043E\u043F\u0430\u0441\u043D\u043E\u0441\u0442",
      hazardStatements: "\u041F\u0440\u0435\u0434\u0443\u043F\u0440\u0435\u0436\u0434\u0435\u043D\u0438\u044F \u0437\u0430 \u043E\u043F\u0430\u0441\u043D\u043E\u0441\u0442",
      precautions: "\u041F\u0440\u0435\u043F\u043E\u0440\u044A\u043A\u0438 \u0437\u0430 \u0431\u0435\u0437\u043E\u043F\u0430\u0441\u043D\u043E\u0441\u0442",
      dataInfo: "\u0414\u0430\u043D\u043D\u0438, \u043A\u043E\u0438\u0442\u043E \u0442\u043E\u0437\u0438 \u043F\u0440\u043E\u0434\u0443\u043A\u0442 \u0441\u044A\u0431\u0438\u0440\u0430",
      dataInfoLink: "\u0418\u043D\u0444\u043E\u0440\u043C\u0430\u0446\u0438\u044F \u0437\u0430 \u0434\u0430\u043D\u043D\u0438\u0442\u0435 \u043E\u0442 \u043F\u0440\u043E\u0438\u0437\u0432\u043E\u0434\u0438\u0442\u0435\u043B\u044F"
    },
    cs: {
      withdrawHeading: "Odstoupen\xED od smlouvy",
      withdrawIntro: "T\xEDmto formul\xE1\u0159em odstoup\xEDte od n\xE1kupu. Nemus\xEDte uv\xE1d\u011Bt d\u016Fvod. Pole ozna\u010Den\xE1 * jsou povinn\xE1.",
      name: "Jm\xE9no",
      email: "E-mailov\xE1 adresa",
      order: "\u010C\xEDslo objedn\xE1vky",
      orderDate: "Datum objedn\xE1vky",
      items: "Vracen\xE9 polo\u017Eky",
      itemsHint: "Ponechte pr\xE1zdn\xE9, chcete-li odstoupit od cel\xE9 objedn\xE1vky.",
      errorSummary: "Opravte pros\xEDm n\xE1sleduj\xEDc\xED:",
      errRequired: "{field}: vypl\u0148te toto pole.",
      errEmail: "Zadejte platnou e-mailovou adresu.",
      sending: "Odes\xEDl\xE1n\xED...",
      successHeading: "Va\u0161e odstoupen\xED jsme obdr\u017Eeli",
      successBody: "Va\u0161e odstoupen\xED jsme obdr\u017Eeli {date} v {time} a potvrzen\xED o p\u0159ijet\xED jsme poslali na {email}. Obchod je zkontroluje a ozve se v\xE1m ohledn\u011B dal\u0161\xEDch krok\u016F.",
      successNoReceipt: "Va\u0161e odstoupen\xED jsme obdr\u017Eeli {date} v {time}, ale potvrzen\xED o p\u0159ijet\xED se nepoda\u0159ilo odeslat na {email}. Ulo\u017Ete si nebo vytiskn\u011Bte tuto str\xE1nku: je to va\u0161e potvrzen\xED a obsahuje \xFAdaje, kter\xE9 jste odeslali. Obchod va\u0161e odstoupen\xED zkontroluje a ozve se v\xE1m ohledn\u011B dal\u0161\xEDch krok\u016F.",
      reference: "Referen\u010Dn\xED \u010D\xEDslo",
      failure: "Va\u0161e odstoupen\xED se nepoda\u0159ilo odeslat. Zkuste to znovu nebo kontaktujte obchod p\u0159\xEDmo.",
      pickerLooking: "Hled\xE1me polo\u017Eky va\u0161\xED objedn\xE1vky...",
      pickerFound: "Polo\u017Eky va\u0161\xED objedn\xE1vky jsou uvedeny n\xED\u017Ee.",
      pickerNone: "Polo\u017Eky t\xE9to objedn\xE1vky se nepoda\u0159ilo zobrazit. Popi\u0161te je n\xED\u017Ee nebo pole ponechte pr\xE1zdn\xE9 pro celou objedn\xE1vku.",
      pickerHint: "Za\u0161krtn\u011Bte vracen\xE9 polo\u017Eky. Neza\u0161krtnete-li nic, odstoup\xEDte od cel\xE9 objedn\xE1vky.",
      quantity: "Po\u010Det",
      pickerExcluded: "Obchod tuto polo\u017Eku vylou\u010Dil z odstoupen\xED.",
      details: "Dal\u0161\xED informace",
      detailsHint: "Cokoli dal\u0161\xEDho chcete obchodu sd\u011Blit. Odstoupen\xED nemus\xEDte zd\u016Fvod\u0148ovat.",
      periodNote: "Tento obchod v\xE1m d\xE1v\xE1 na odstoupen\xED {days} dn\xED od p\u0159evzet\xED objedn\xE1vky.",
      lawNote: "Od smlouvy m\u016F\u017Eete odstoupit do {days} dn\xED od p\u0159evzet\xED objedn\xE1vky.",
      orderOptional: "Nepovinn\xE9, pokud uvedete e-mailovou adresu z objedn\xE1vky.",
      exclusionNote: "Tento obchod vylu\u010Duje n\u011Bkter\xE9 polo\u017Eky z odstoupen\xED: {list}. Pokud si mysl\xEDte, \u017Ee se to na va\u0161i polo\u017Eku nevztahuje, m\u016F\u017Eete odstoupen\xED p\u0159esto odeslat a obchod je zkontroluje.",
      privacyNote: "P\u0159e\u010Dt\u011Bte si pros\xEDm na\u0161e {link}.",
      privacyLink: "informace o ochran\u011B osobn\xEDch \xFAdaj\u016F",
      safetyHeading: "Informace o bezpe\u010Dnosti v\xFDrobku",
      manufacturer: "V\xFDrobce",
      responsiblePerson: "Odpov\u011Bdn\xE1 osoba v EU",
      identifiers: "Identifikace v\xFDrobku",
      warnings: "Upozorn\u011Bn\xED a bezpe\u010Dnostn\xED informace",
      safetySummary: "Bezpe\u010Dnost v\xFDrobku (v\xFDrobce: {name})",
      hazardHeading: "Ozna\u010Den\xED nebezpe\u010Dnosti",
      hazardStatements: "Standardn\xED v\u011Bty o nebezpe\u010Dnosti",
      precautions: "Pokyny pro bezpe\u010Dn\xE9 zach\xE1zen\xED",
      dataInfo: "Data, kter\xE1 tento v\xFDrobek shroma\u017E\u010Fuje",
      dataInfoLink: "Informace v\xFDrobce o datech"
    },
    da: {
      withdrawHeading: "Fortryd din aftale",
      withdrawIntro: "Brug denne formular til at fortryde dit k\xF8b. Du beh\xF8ver ikke at give en begrundelse. Felter markeret med * skal udfyldes.",
      name: "Navn",
      email: "E-mailadresse",
      order: "Ordrenummer",
      orderDate: "Ordredato",
      items: "Varer, du returnerer",
      itemsHint: "Lad feltet st\xE5 tomt for at fortryde hele ordren.",
      errorSummary: "Ret venligst f\xF8lgende:",
      errRequired: "{field}: udfyld venligst dette felt.",
      errEmail: "Indtast en gyldig e-mailadresse.",
      sending: "Sender...",
      successHeading: "Vi har modtaget din fortrydelse",
      successBody: "Vi modtog din fortrydelse den {date} kl. {time} og sendte en kvittering til {email}. Butikken gennemg\xE5r den og kontakter dig om de n\xE6ste skridt.",
      successNoReceipt: "Vi modtog din fortrydelse den {date} kl. {time}, men kunne ikke sende en kvittering til {email}. Gem eller udskriv denne side nu: den er din bekr\xE6ftelse og viser de oplysninger, du har sendt. Butikken gennemg\xE5r din fortrydelse og kontakter dig om de n\xE6ste skridt.",
      reference: "Reference",
      failure: "Din fortrydelse kunne ikke sendes. Pr\xF8v igen, eller kontakt butikken direkte for at fortryde.",
      pickerLooking: "Finder varerne i din ordre...",
      pickerFound: "Varerne i din ordre st\xE5r nedenfor.",
      pickerNone: "Vi kunne ikke vise varerne i denne ordre. Beskriv dem nedenfor, eller lad feltet st\xE5 tomt for hele ordren.",
      pickerHint: "S\xE6t kryds ved de varer, du returnerer. S\xE6t ingen krydser for at fortryde hele ordren.",
      quantity: "Antal",
      pickerExcluded: "Undtaget fra fortrydelsesretten af butikken.",
      details: "Yderligere oplysninger",
      detailsHint: "Alt andet, du vil fort\xE6lle butikken. Du beh\xF8ver ikke at begrunde din fortrydelse.",
      periodNote: "Denne butik giver dig {days} dage fra modtagelsen af din ordre til at fortryde.",
      lawNote: "Du kan fortryde inden for {days} dage fra modtagelsen af din ordre.",
      orderOptional: "Valgfrit, hvis du bruger e-mailadressen fra din ordre.",
      exclusionNote: "Denne butik undtager nogle varer fra fortrydelsesretten: {list}. Hvis du mener, at det ikke g\xE6lder din vare, kan du stadig sende din fortrydelse, og butikken vil gennemg\xE5 den.",
      privacyNote: "Se vores {link}.",
      privacyLink: "privatlivspolitik",
      safetyHeading: "Oplysninger om produktsikkerhed",
      manufacturer: "Producent",
      responsiblePerson: "Ansvarlig person i EU",
      identifiers: "Produktidentifikation",
      warnings: "Advarsler og sikkerhedsoplysninger",
      safetySummary: "Produktsikkerhed (producent: {name})",
      hazardHeading: "Farem\xE6rkning",
      hazardStatements: "Fares\xE6tninger",
      precautions: "Sikkerhedss\xE6tninger",
      dataInfo: "Data, som dette produkt indsamler",
      dataInfoLink: "Producentens oplysninger om data"
    },
    el: {
      withdrawHeading: "\u03A5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7 \u03B1\u03C0\u03CC \u03C4\u03B7 \u03C3\u03CD\u03BC\u03B2\u03B1\u03C3\u03B7",
      withdrawIntro: "\u03A7\u03C1\u03B7\u03C3\u03B9\u03BC\u03BF\u03C0\u03BF\u03B9\u03AE\u03C3\u03C4\u03B5 \u03B1\u03C5\u03C4\u03CC \u03C4\u03BF \u03AD\u03BD\u03C4\u03C5\u03C0\u03BF \u03B3\u03B9\u03B1 \u03BD\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03C9\u03C1\u03AE\u03C3\u03B5\u03C4\u03B5 \u03B1\u03C0\u03CC \u03C4\u03B7\u03BD \u03B1\u03B3\u03BF\u03C1\u03AC \u03C3\u03B1\u03C2. \u0394\u03B5\u03BD \u03C7\u03C1\u03B5\u03B9\u03AC\u03B6\u03B5\u03C4\u03B1\u03B9 \u03BD\u03B1 \u03B1\u03BD\u03B1\u03C6\u03AD\u03C1\u03B5\u03C4\u03B5 \u03BB\u03CC\u03B3\u03BF. \u03A4\u03B1 \u03C0\u03B5\u03B4\u03AF\u03B1 \u03BC\u03B5 * \u03B5\u03AF\u03BD\u03B1\u03B9 \u03C5\u03C0\u03BF\u03C7\u03C1\u03B5\u03C9\u03C4\u03B9\u03BA\u03AC.",
      name: "\u038C\u03BD\u03BF\u03BC\u03B1",
      email: "\u0394\u03B9\u03B5\u03CD\u03B8\u03C5\u03BD\u03C3\u03B7 email",
      order: "\u0391\u03C1\u03B9\u03B8\u03BC\u03CC\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2",
      orderDate: "\u0397\u03BC\u03B5\u03C1\u03BF\u03BC\u03B7\u03BD\u03AF\u03B1 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2",
      items: "\u0395\u03AF\u03B4\u03B7 \u03C0\u03BF\u03C5 \u03B5\u03C0\u03B9\u03C3\u03C4\u03C1\u03AD\u03C6\u03B5\u03C4\u03B5",
      itemsHint: "\u0391\u03C6\u03AE\u03C3\u03C4\u03B5 \u03BA\u03B5\u03BD\u03CC \u03B3\u03B9\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7 \u03B1\u03C0\u03CC \u03BF\u03BB\u03CC\u03BA\u03BB\u03B7\u03C1\u03B7 \u03C4\u03B7\u03BD \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1.",
      errorSummary: "\u0394\u03B9\u03BF\u03C1\u03B8\u03CE\u03C3\u03C4\u03B5 \u03C4\u03B1 \u03B5\u03BE\u03AE\u03C2:",
      errRequired: "{field}: \u03C3\u03C5\u03BC\u03C0\u03BB\u03B7\u03C1\u03CE\u03C3\u03C4\u03B5 \u03B1\u03C5\u03C4\u03CC \u03C4\u03BF \u03C0\u03B5\u03B4\u03AF\u03BF.",
      errEmail: "\u0395\u03B9\u03C3\u03B1\u03B3\u03AC\u03B3\u03B5\u03C4\u03B5 \u03AD\u03B3\u03BA\u03C5\u03C1\u03B7 \u03B4\u03B9\u03B5\u03CD\u03B8\u03C5\u03BD\u03C3\u03B7 email.",
      sending: "\u0391\u03C0\u03BF\u03C3\u03C4\u03BF\u03BB\u03AE...",
      successHeading: "\u039B\u03AC\u03B2\u03B1\u03BC\u03B5 \u03C4\u03B7\u03BD \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03AE \u03C3\u03B1\u03C2",
      successBody: "\u039B\u03AC\u03B2\u03B1\u03BC\u03B5 \u03C4\u03B7\u03BD \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03AE \u03C3\u03B1\u03C2 \u03C3\u03C4\u03B9\u03C2 {date} \u03BA\u03B1\u03B9 \u03CE\u03C1\u03B1 {time} \u03BA\u03B1\u03B9 \u03C3\u03C4\u03B5\u03AF\u03BB\u03B1\u03BC\u03B5 \u03B1\u03C0\u03CC\u03B4\u03B5\u03B9\u03BE\u03B7 \u03C0\u03B1\u03C1\u03B1\u03BB\u03B1\u03B2\u03AE\u03C2 \u03C3\u03C4\u03BF {email}. \u03A4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1 \u03B8\u03B1 \u03C4\u03B7\u03BD \u03B5\u03BB\u03AD\u03B3\u03BE\u03B5\u03B9 \u03BA\u03B1\u03B9 \u03B8\u03B1 \u03B5\u03C0\u03B9\u03BA\u03BF\u03B9\u03BD\u03C9\u03BD\u03AE\u03C3\u03B5\u03B9 \u03BC\u03B1\u03B6\u03AF \u03C3\u03B1\u03C2 \u03B3\u03B9\u03B1 \u03C4\u03B1 \u03B5\u03C0\u03CC\u03BC\u03B5\u03BD\u03B1 \u03B2\u03AE\u03BC\u03B1\u03C4\u03B1.",
      successNoReceipt: "\u039B\u03AC\u03B2\u03B1\u03BC\u03B5 \u03C4\u03B7\u03BD \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03AE \u03C3\u03B1\u03C2 \u03C3\u03C4\u03B9\u03C2 {date} \u03BA\u03B1\u03B9 \u03CE\u03C1\u03B1 {time}, \u03B1\u03BB\u03BB\u03AC \u03B4\u03B5\u03BD \u03BC\u03C0\u03BF\u03C1\u03AD\u03C3\u03B1\u03BC\u03B5 \u03BD\u03B1 \u03C3\u03C4\u03B5\u03AF\u03BB\u03BF\u03C5\u03BC\u03B5 \u03B1\u03C0\u03CC\u03B4\u03B5\u03B9\u03BE\u03B7 \u03C0\u03B1\u03C1\u03B1\u03BB\u03B1\u03B2\u03AE\u03C2 \u03C3\u03C4\u03BF {email}. \u0391\u03C0\u03BF\u03B8\u03B7\u03BA\u03B5\u03CD\u03C3\u03C4\u03B5 \u03AE \u03B5\u03BA\u03C4\u03C5\u03C0\u03CE\u03C3\u03C4\u03B5 \u03C4\u03CE\u03C1\u03B1 \u03B1\u03C5\u03C4\u03AE \u03C4\u03B7 \u03C3\u03B5\u03BB\u03AF\u03B4\u03B1: \u03B5\u03AF\u03BD\u03B1\u03B9 \u03B7 \u03B5\u03C0\u03B9\u03B2\u03B5\u03B2\u03B1\u03AF\u03C9\u03C3\u03AE \u03C3\u03B1\u03C2 \u03BA\u03B1\u03B9 \u03B4\u03B5\u03AF\u03C7\u03BD\u03B5\u03B9 \u03C4\u03B1 \u03C3\u03C4\u03BF\u03B9\u03C7\u03B5\u03AF\u03B1 \u03C0\u03BF\u03C5 \u03C3\u03C4\u03B5\u03AF\u03BB\u03B1\u03C4\u03B5. \u03A4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1 \u03B8\u03B1 \u03B5\u03BB\u03AD\u03B3\u03BE\u03B5\u03B9 \u03C4\u03B7\u03BD \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03AE \u03C3\u03B1\u03C2 \u03BA\u03B1\u03B9 \u03B8\u03B1 \u03B5\u03C0\u03B9\u03BA\u03BF\u03B9\u03BD\u03C9\u03BD\u03AE\u03C3\u03B5\u03B9 \u03BC\u03B1\u03B6\u03AF \u03C3\u03B1\u03C2 \u03B3\u03B9\u03B1 \u03C4\u03B1 \u03B5\u03C0\u03CC\u03BC\u03B5\u03BD\u03B1 \u03B2\u03AE\u03BC\u03B1\u03C4\u03B1.",
      reference: "\u0391\u03C1\u03B9\u03B8\u03BC\u03CC\u03C2 \u03B1\u03BD\u03B1\u03C6\u03BF\u03C1\u03AC\u03C2",
      failure: "\u0397 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03AE \u03C3\u03B1\u03C2 \u03B4\u03B5\u03BD \u03C3\u03C4\u03AC\u03BB\u03B8\u03B7\u03BA\u03B5. \u0394\u03BF\u03BA\u03B9\u03BC\u03AC\u03C3\u03C4\u03B5 \u03BE\u03B1\u03BD\u03AC \u03AE \u03B5\u03C0\u03B9\u03BA\u03BF\u03B9\u03BD\u03C9\u03BD\u03AE\u03C3\u03C4\u03B5 \u03B1\u03C0\u03B5\u03C5\u03B8\u03B5\u03AF\u03B1\u03C2 \u03BC\u03B5 \u03C4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1.",
      pickerLooking: "\u0391\u03BD\u03B1\u03B6\u03AE\u03C4\u03B7\u03C3\u03B7 \u03C4\u03C9\u03BD \u03B5\u03B9\u03B4\u03CE\u03BD \u03C4\u03B7\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2 \u03C3\u03B1\u03C2...",
      pickerFound: "\u03A4\u03B1 \u03B5\u03AF\u03B4\u03B7 \u03C4\u03B7\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2 \u03C3\u03B1\u03C2 \u03B5\u03BC\u03C6\u03B1\u03BD\u03AF\u03B6\u03BF\u03BD\u03C4\u03B1\u03B9 \u03C0\u03B1\u03C1\u03B1\u03BA\u03AC\u03C4\u03C9.",
      pickerNone: "\u0394\u03B5\u03BD \u03AE\u03C4\u03B1\u03BD \u03B4\u03C5\u03BD\u03B1\u03C4\u03AE \u03B7 \u03B5\u03BC\u03C6\u03AC\u03BD\u03B9\u03C3\u03B7 \u03C4\u03C9\u03BD \u03B5\u03B9\u03B4\u03CE\u03BD \u03B1\u03C5\u03C4\u03AE\u03C2 \u03C4\u03B7\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2. \u03A0\u03B5\u03C1\u03B9\u03B3\u03C1\u03AC\u03C8\u03C4\u03B5 \u03C4\u03B1 \u03C0\u03B1\u03C1\u03B1\u03BA\u03AC\u03C4\u03C9 \u03AE \u03B1\u03C6\u03AE\u03C3\u03C4\u03B5 \u03C4\u03BF \u03C0\u03B5\u03B4\u03AF\u03BF \u03BA\u03B5\u03BD\u03CC \u03B3\u03B9\u03B1 \u03BF\u03BB\u03CC\u03BA\u03BB\u03B7\u03C1\u03B7 \u03C4\u03B7\u03BD \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1.",
      pickerHint: "\u0395\u03C0\u03B9\u03BB\u03AD\u03BE\u03C4\u03B5 \u03C4\u03B1 \u03B5\u03AF\u03B4\u03B7 \u03C0\u03BF\u03C5 \u03B5\u03C0\u03B9\u03C3\u03C4\u03C1\u03AD\u03C6\u03B5\u03C4\u03B5. \u039C\u03B7\u03BD \u03B5\u03C0\u03B9\u03BB\u03AD\u03BE\u03B5\u03C4\u03B5 \u03C4\u03AF\u03C0\u03BF\u03C4\u03B1 \u03B3\u03B9\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7 \u03B1\u03C0\u03CC \u03BF\u03BB\u03CC\u03BA\u03BB\u03B7\u03C1\u03B7 \u03C4\u03B7\u03BD \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1.",
      quantity: "\u03A0\u03BF\u03C3\u03CC\u03C4\u03B7\u03C4\u03B1",
      pickerExcluded: "\u0395\u03BE\u03B1\u03B9\u03C1\u03B5\u03AF\u03C4\u03B1\u03B9 \u03B1\u03C0\u03CC \u03C4\u03BF \u03B4\u03B9\u03BA\u03B1\u03AF\u03C9\u03BC\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7\u03C2 \u03B1\u03C0\u03CC \u03C4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1.",
      details: "\u03A0\u03C1\u03CC\u03C3\u03B8\u03B5\u03C4\u03B5\u03C2 \u03C0\u03BB\u03B7\u03C1\u03BF\u03C6\u03BF\u03C1\u03AF\u03B5\u03C2",
      detailsHint: "\u039F\u03C4\u03B9\u03B4\u03AE\u03C0\u03BF\u03C4\u03B5 \u03AC\u03BB\u03BB\u03BF \u03B8\u03AD\u03BB\u03B5\u03C4\u03B5 \u03BD\u03B1 \u03C0\u03B5\u03AF\u03C4\u03B5 \u03C3\u03C4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1. \u0394\u03B5\u03BD \u03C7\u03C1\u03B5\u03B9\u03AC\u03B6\u03B5\u03C4\u03B1\u03B9 \u03BD\u03B1 \u03B1\u03B9\u03C4\u03B9\u03BF\u03BB\u03BF\u03B3\u03AE\u03C3\u03B5\u03C4\u03B5 \u03C4\u03B7\u03BD \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7.",
      periodNote: "\u0391\u03C5\u03C4\u03CC \u03C4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1 \u03C3\u03AC\u03C2 \u03B4\u03AF\u03BD\u03B5\u03B9 {days} \u03B7\u03BC\u03AD\u03C1\u03B5\u03C2 \u03B1\u03C0\u03CC \u03C4\u03B7\u03BD \u03C0\u03B1\u03C1\u03B1\u03BB\u03B1\u03B2\u03AE \u03C4\u03B7\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2 \u03B3\u03B9\u03B1 \u03BD\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03C9\u03C1\u03AE\u03C3\u03B5\u03C4\u03B5.",
      lawNote: "\u039C\u03C0\u03BF\u03C1\u03B5\u03AF\u03C4\u03B5 \u03BD\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03C9\u03C1\u03AE\u03C3\u03B5\u03C4\u03B5 \u03B5\u03BD\u03C4\u03CC\u03C2 {days} \u03B7\u03BC\u03B5\u03C1\u03CE\u03BD \u03B1\u03C0\u03CC \u03C4\u03B7\u03BD \u03C0\u03B1\u03C1\u03B1\u03BB\u03B1\u03B2\u03AE \u03C4\u03B7\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2.",
      orderOptional: "\u03A0\u03C1\u03BF\u03B1\u03B9\u03C1\u03B5\u03C4\u03B9\u03BA\u03CC, \u03B1\u03BD \u03C7\u03C1\u03B7\u03C3\u03B9\u03BC\u03BF\u03C0\u03BF\u03B9\u03AE\u03C3\u03B5\u03C4\u03B5 \u03C4\u03BF email \u03C4\u03B7\u03C2 \u03C0\u03B1\u03C1\u03B1\u03B3\u03B3\u03B5\u03BB\u03AF\u03B1\u03C2 \u03C3\u03B1\u03C2.",
      exclusionNote: "\u0391\u03C5\u03C4\u03CC \u03C4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1 \u03B5\u03BE\u03B1\u03B9\u03C1\u03B5\u03AF \u03BF\u03C1\u03B9\u03C3\u03BC\u03AD\u03BD\u03B1 \u03B5\u03AF\u03B4\u03B7 \u03B1\u03C0\u03CC \u03C4\u03BF \u03B4\u03B9\u03BA\u03B1\u03AF\u03C9\u03BC\u03B1 \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03B7\u03C2: {list}. \u0391\u03BD \u03C0\u03B9\u03C3\u03C4\u03B5\u03CD\u03B5\u03C4\u03B5 \u03CC\u03C4\u03B9 \u03B1\u03C5\u03C4\u03CC \u03B4\u03B5\u03BD \u03B9\u03C3\u03C7\u03CD\u03B5\u03B9 \u03B3\u03B9\u03B1 \u03C4\u03BF \u03B5\u03AF\u03B4\u03BF\u03C2 \u03C3\u03B1\u03C2, \u03BC\u03C0\u03BF\u03C1\u03B5\u03AF\u03C4\u03B5 \u03C0\u03B1\u03C1' \u03CC\u03BB\u03B1 \u03B1\u03C5\u03C4\u03AC \u03BD\u03B1 \u03C3\u03C4\u03B5\u03AF\u03BB\u03B5\u03C4\u03B5 \u03C4\u03B7\u03BD \u03C5\u03C0\u03B1\u03BD\u03B1\u03C7\u03CE\u03C1\u03B7\u03C3\u03AE \u03C3\u03B1\u03C2 \u03BA\u03B1\u03B9 \u03C4\u03BF \u03BA\u03B1\u03C4\u03AC\u03C3\u03C4\u03B7\u03BC\u03B1 \u03B8\u03B1 \u03C4\u03B7\u03BD \u03B5\u03BB\u03AD\u03B3\u03BE\u03B5\u03B9.",
      privacyNote: "\u0394\u03B5\u03AF\u03C4\u03B5 \u03C4\u03B7\u03BD {link}.",
      privacyLink: "\u03B5\u03BD\u03B7\u03BC\u03AD\u03C1\u03C9\u03C3\u03B7 \u03B1\u03C0\u03BF\u03C1\u03C1\u03AE\u03C4\u03BF\u03C5 \u03BC\u03B1\u03C2",
      safetyHeading: "\u03A0\u03BB\u03B7\u03C1\u03BF\u03C6\u03BF\u03C1\u03AF\u03B5\u03C2 \u03B1\u03C3\u03C6\u03AC\u03BB\u03B5\u03B9\u03B1\u03C2 \u03C0\u03C1\u03BF\u03CA\u03CC\u03BD\u03C4\u03BF\u03C2",
      manufacturer: "\u039A\u03B1\u03C4\u03B1\u03C3\u03BA\u03B5\u03C5\u03B1\u03C3\u03C4\u03AE\u03C2",
      responsiblePerson: "\u03A5\u03C0\u03B5\u03CD\u03B8\u03C5\u03BD\u03BF \u03C0\u03C1\u03CC\u03C3\u03C9\u03C0\u03BF \u03C3\u03C4\u03B7\u03BD \u0395\u0395",
      identifiers: "\u03A4\u03B1\u03C5\u03C4\u03BF\u03C0\u03BF\u03AF\u03B7\u03C3\u03B7 \u03C0\u03C1\u03BF\u03CA\u03CC\u03BD\u03C4\u03BF\u03C2",
      warnings: "\u03A0\u03C1\u03BF\u03B5\u03B9\u03B4\u03BF\u03C0\u03BF\u03B9\u03AE\u03C3\u03B5\u03B9\u03C2 \u03BA\u03B1\u03B9 \u03C0\u03BB\u03B7\u03C1\u03BF\u03C6\u03BF\u03C1\u03AF\u03B5\u03C2 \u03B1\u03C3\u03C6\u03AC\u03BB\u03B5\u03B9\u03B1\u03C2",
      safetySummary: "\u0391\u03C3\u03C6\u03AC\u03BB\u03B5\u03B9\u03B1 \u03C0\u03C1\u03BF\u03CA\u03CC\u03BD\u03C4\u03BF\u03C2 (\u03BA\u03B1\u03C4\u03B1\u03C3\u03BA\u03B5\u03C5\u03B1\u03C3\u03C4\u03AE\u03C2: {name})",
      hazardHeading: "\u0395\u03C0\u03B9\u03C3\u03AE\u03BC\u03B1\u03BD\u03C3\u03B7 \u03BA\u03B9\u03BD\u03B4\u03CD\u03BD\u03BF\u03C5",
      hazardStatements: "\u0394\u03B7\u03BB\u03CE\u03C3\u03B5\u03B9\u03C2 \u03B5\u03C0\u03B9\u03BA\u03B9\u03BD\u03B4\u03C5\u03BD\u03CC\u03C4\u03B7\u03C4\u03B1\u03C2",
      precautions: "\u0394\u03B7\u03BB\u03CE\u03C3\u03B5\u03B9\u03C2 \u03C0\u03C1\u03BF\u03C6\u03C5\u03BB\u03AC\u03BE\u03B5\u03C9\u03BD",
      dataInfo: "\u0394\u03B5\u03B4\u03BF\u03BC\u03AD\u03BD\u03B1 \u03C0\u03BF\u03C5 \u03C3\u03C5\u03BB\u03BB\u03AD\u03B3\u03B5\u03B9 \u03B1\u03C5\u03C4\u03CC \u03C4\u03BF \u03C0\u03C1\u03BF\u03CA\u03CC\u03BD",
      dataInfoLink: "\u03A0\u03BB\u03B7\u03C1\u03BF\u03C6\u03BF\u03C1\u03AF\u03B5\u03C2 \u03C4\u03BF\u03C5 \u03BA\u03B1\u03C4\u03B1\u03C3\u03BA\u03B5\u03C5\u03B1\u03C3\u03C4\u03AE \u03B3\u03B9\u03B1 \u03C4\u03B1 \u03B4\u03B5\u03B4\u03BF\u03BC\u03AD\u03BD\u03B1"
    },
    es: {
      withdrawHeading: "Desistir de su contrato",
      withdrawIntro: "Utilice este formulario para desistir de su compra. No necesita indicar ning\xFAn motivo. Los campos marcados con * son obligatorios.",
      name: "Nombre",
      email: "Correo electr\xF3nico",
      order: "N\xFAmero de pedido",
      orderDate: "Fecha del pedido",
      items: "Art\xEDculos que devuelve",
      itemsHint: "D\xE9jelo vac\xEDo para desistir de todo el pedido.",
      errorSummary: "Corrija lo siguiente:",
      errRequired: "{field}: rellene este campo.",
      errEmail: "Introduzca una direcci\xF3n de correo electr\xF3nico v\xE1lida.",
      sending: "Enviando...",
      successHeading: "Hemos recibido su desistimiento",
      successBody: "Recibimos su desistimiento el {date} a las {time} y enviamos un acuse de recibo a {email}. La tienda lo revisar\xE1 y se pondr\xE1 en contacto con usted sobre los siguientes pasos.",
      successNoReceipt: "Recibimos su desistimiento el {date} a las {time}, pero no pudimos enviar un acuse de recibo a {email}. Guarde o imprima esta p\xE1gina ahora: es su confirmaci\xF3n y muestra los datos que envi\xF3. La tienda revisar\xE1 su desistimiento y se pondr\xE1 en contacto con usted sobre los siguientes pasos.",
      reference: "Referencia",
      failure: "No se pudo enviar su desistimiento. Int\xE9ntelo de nuevo o p\xF3ngase en contacto directamente con la tienda para desistir.",
      pickerLooking: "Buscando los art\xEDculos de su pedido...",
      pickerFound: "Los art\xEDculos de su pedido aparecen a continuaci\xF3n.",
      pickerNone: "No pudimos mostrar los art\xEDculos de este pedido. Descr\xEDbalos a continuaci\xF3n o deje el campo vac\xEDo para todo el pedido.",
      pickerHint: "Marque los art\xEDculos que devuelve. No marque ninguno para desistir de todo el pedido.",
      quantity: "Cantidad",
      pickerExcluded: "Excluido del desistimiento por la tienda.",
      details: "Informaci\xF3n adicional",
      detailsHint: "Cualquier otra cosa que quiera comunicar a la tienda. No necesita indicar el motivo del desistimiento.",
      periodNote: "Esta tienda le concede {days} d\xEDas desde la recepci\xF3n de su pedido para desistir.",
      lawNote: "Puede desistir en un plazo de {days} d\xEDas desde la recepci\xF3n de su pedido.",
      orderOptional: "Opcional si utiliza el correo electr\xF3nico de su pedido.",
      exclusionNote: "Esta tienda excluye algunos art\xEDculos del desistimiento: {list}. Si cree que esto no es correcto para su art\xEDculo, puede enviar igualmente su desistimiento y la tienda lo revisar\xE1.",
      privacyNote: "Consulte nuestra {link}.",
      privacyLink: "pol\xEDtica de privacidad",
      safetyHeading: "Informaci\xF3n sobre la seguridad del producto",
      manufacturer: "Fabricante",
      responsiblePerson: "Persona responsable en la UE",
      identifiers: "Identificaci\xF3n del producto",
      warnings: "Advertencias e informaci\xF3n de seguridad",
      safetySummary: "Seguridad del producto (fabricante: {name})",
      hazardHeading: "Etiquetado de peligro",
      hazardStatements: "Indicaciones de peligro",
      precautions: "Consejos de prudencia",
      dataInfo: "Datos que recoge este producto",
      dataInfoLink: "Informaci\xF3n del fabricante sobre los datos"
    },
    et: {
      withdrawHeading: "Lepingust taganemine",
      withdrawIntro: "Selle vormiga saate oma ostust taganeda. P\xF5hjust ei pea esitama. T\xE4rniga * t\xE4histatud v\xE4ljad on kohustuslikud.",
      name: "Nimi",
      email: "E-posti aadress",
      order: "Tellimuse number",
      orderDate: "Tellimuse kuup\xE4ev",
      items: "Tagastatavad tooted",
      itemsHint: "J\xE4tke t\xFChjaks, et taganeda kogu tellimusest.",
      errorSummary: "Palun parandage j\xE4rgmine:",
      errRequired: "{field}: palun t\xE4itke see v\xE4li.",
      errEmail: "Sisestage kehtiv e-posti aadress.",
      sending: "Saatmine...",
      successHeading: "Teie taganemisavaldus on k\xE4tte saadud",
      successBody: "Saime teie taganemisavalduse k\xE4tte {date} kell {time} ja saatsime kinnituse aadressile {email}. Pood vaatab selle l\xE4bi ja v\xF5tab teiega j\xE4rgmiste sammude osas \xFChendust.",
      successNoReceipt: "Saime teie taganemisavalduse k\xE4tte {date} kell {time}, kuid kinnitust ei \xF5nnestunud saata aadressile {email}. Salvestage v\xF5i printige see leht kohe: see on teie kinnitus ja n\xE4itab teie saadetud andmeid. Pood vaatab teie taganemisavalduse l\xE4bi ja v\xF5tab teiega j\xE4rgmiste sammude osas \xFChendust.",
      reference: "Viitenumber",
      failure: "Teie taganemisavaldust ei \xF5nnestunud saata. Proovige uuesti v\xF5i v\xF5tke taganemiseks otse poega \xFChendust.",
      pickerLooking: "Otsime teie tellimuse tooteid...",
      pickerFound: "Teie tellimuse tooted on loetletud allpool.",
      pickerNone: "Selle tellimuse tooteid ei \xF5nnestunud kuvada. Kirjeldage neid allpool v\xF5i j\xE4tke v\xE4li kogu tellimuse puhul t\xFChjaks.",
      pickerHint: "M\xE4rkige tagastatavad tooted. Kui te midagi ei m\xE4rgi, taganete kogu tellimusest.",
      quantity: "Kogus",
      pickerExcluded: "Pood on selle toote taganemis\xF5igusest v\xE4lja j\xE4tnud.",
      details: "Lisateave",
      detailsHint: "K\xF5ik muu, mida soovite poele \xF6elda. Taganemist ei pea p\xF5hjendama.",
      periodNote: "See pood annab teile taganemiseks {days} p\xE4eva alates tellimuse k\xE4ttesaamisest.",
      lawNote: "V\xF5ite taganeda {days} p\xE4eva jooksul alates tellimuse k\xE4ttesaamisest.",
      orderOptional: "Valikuline, kui kasutate oma tellimuse e-posti aadressi.",
      exclusionNote: "See pood j\xE4tab m\xF5ned tooted taganemis\xF5igusest v\xE4lja: {list}. Kui leiate, et see ei kehti teie toote kohta, v\xF5ite oma taganemisavalduse siiski saata ja pood vaatab selle l\xE4bi.",
      privacyNote: "Palun tutvuge meie {link}.",
      privacyLink: "privaatsusteatega",
      safetyHeading: "Tooteohutuse teave",
      manufacturer: "Tootja",
      responsiblePerson: "Vastutav isik ELis",
      identifiers: "Toote identifitseerimine",
      warnings: "Hoiatused ja ohutusteave",
      safetySummary: "Tooteohutus (tootja: {name})",
      hazardHeading: "Ohum\xE4rgistus",
      hazardStatements: "Ohulaused",
      precautions: "Hoiatuslaused",
      dataInfo: "Andmed, mida see toode kogub",
      dataInfoLink: "Tootja teave andmete kohta"
    },
    fi: {
      withdrawHeading: "Peruuta sopimuksesi",
      withdrawIntro: "T\xE4ll\xE4 lomakkeella voit peruuttaa ostoksesi. Sinun ei tarvitse kertoa syyt\xE4. T\xE4hdell\xE4 * merkityt kent\xE4t ovat pakollisia.",
      name: "Nimi",
      email: "S\xE4hk\xF6postiosoite",
      order: "Tilausnumero",
      orderDate: "Tilausp\xE4iv\xE4",
      items: "Palautettavat tuotteet",
      itemsHint: "J\xE4t\xE4 tyhj\xE4ksi, jos peruutat koko tilauksen.",
      errorSummary: "Korjaa seuraavat:",
      errRequired: "{field}: t\xE4yt\xE4 t\xE4m\xE4 kentt\xE4.",
      errEmail: "Anna kelvollinen s\xE4hk\xF6postiosoite.",
      sending: "L\xE4hetet\xE4\xE4n...",
      successHeading: "Peruutuksesi on vastaanotettu",
      successBody: "Vastaanotimme peruutuksesi {date} klo {time} ja l\xE4hetimme vastaanottokuittauksen osoitteeseen {email}. Kauppa tarkistaa sen ja ottaa sinuun yhteytt\xE4 seuraavista vaiheista.",
      successNoReceipt: "Vastaanotimme peruutuksesi {date} klo {time}, mutta emme voineet l\xE4hett\xE4\xE4 vastaanottokuittausta osoitteeseen {email}. Tallenna tai tulosta t\xE4m\xE4 sivu nyt: se on vahvistuksesi ja n\xE4ytt\xE4\xE4 l\xE4hett\xE4m\xE4si tiedot. Kauppa tarkistaa peruutuksesi ja ottaa sinuun yhteytt\xE4 seuraavista vaiheista.",
      reference: "Viite",
      failure: "Peruutustasi ei voitu l\xE4hett\xE4\xE4. Yrit\xE4 uudelleen tai ota yhteytt\xE4 suoraan kauppaan peruuttaaksesi.",
      pickerLooking: "Haetaan tilauksesi tuotteita...",
      pickerFound: "Tilauksesi tuotteet n\xE4kyv\xE4t alla.",
      pickerNone: "T\xE4m\xE4n tilauksen tuotteita ei voitu n\xE4ytt\xE4\xE4. Kuvaile ne alla tai j\xE4t\xE4 kentt\xE4 tyhj\xE4ksi koko tilauksen osalta.",
      pickerHint: "Valitse palautettavat tuotteet. Jos et valitse mit\xE4\xE4n, peruutat koko tilauksen.",
      quantity: "M\xE4\xE4r\xE4",
      pickerExcluded: "Kauppa on rajannut t\xE4m\xE4n tuotteen peruuttamisoikeuden ulkopuolelle.",
      details: "Lis\xE4tiedot",
      detailsHint: "Muuta, mit\xE4 haluat kertoa kaupalle. Sinun ei tarvitse perustella peruutusta.",
      periodNote: "T\xE4m\xE4 kauppa antaa sinulle {days} p\xE4iv\xE4\xE4 tilauksen vastaanottamisesta peruuttaaksesi.",
      lawNote: "Voit peruuttaa {days} p\xE4iv\xE4n kuluessa tilauksen vastaanottamisesta.",
      orderOptional: "Vapaaehtoinen, jos k\xE4yt\xE4t tilauksesi s\xE4hk\xF6postiosoitetta.",
      exclusionNote: "T\xE4m\xE4 kauppa rajaa joitakin tuotteita peruuttamisoikeuden ulkopuolelle: {list}. Jos mielest\xE4si t\xE4m\xE4 ei koske tuotettasi, voit silti l\xE4hett\xE4\xE4 peruutuksesi, ja kauppa tarkistaa sen.",
      privacyNote: "Tutustu {link}.",
      privacyLink: "tietosuojaselosteeseemme",
      safetyHeading: "Tuoteturvallisuustiedot",
      manufacturer: "Valmistaja",
      responsiblePerson: "Vastuuhenkil\xF6 EU:ssa",
      identifiers: "Tuotteen tunnistetiedot",
      warnings: "Varoitukset ja turvallisuustiedot",
      safetySummary: "Tuoteturvallisuus (valmistaja: {name})",
      hazardHeading: "Varoitusmerkinn\xE4t",
      hazardStatements: "Vaaralausekkeet",
      precautions: "Turvalausekkeet",
      dataInfo: "T\xE4m\xE4n tuotteen ker\xE4\xE4m\xE4t tiedot",
      dataInfoLink: "Valmistajan tiedot datasta"
    },
    ga: {
      withdrawHeading: "Tarraing siar \xF3 do chonradh",
      withdrawIntro: "\xDAs\xE1id an fhoirm seo chun tarraingt siar \xF3 do cheannach. N\xED g\xE1 duit c\xFAis a thabhairt. T\xE1 na r\xE9ims\xED at\xE1 marc\xE1ilte le * riachtanach.",
      name: "Ainm",
      email: "Seoladh r\xEDomhphoist",
      order: "Uimhir an ordaithe",
      orderDate: "D\xE1ta an ordaithe",
      items: "Earra\xED at\xE1 \xE1 dtabhairt ar ais agat",
      itemsHint: "F\xE1g folamh \xE9 chun tarraingt siar \xF3n ord\xFA ar fad.",
      errorSummary: "Ceartaigh an m\xE9id seo a leanas:",
      errRequired: "{field}: l\xEDon isteach an r\xE9imse seo.",
      errEmail: "Cuir isteach seoladh r\xEDomhphoist bail\xED.",
      sending: "\xC1 sheoladh...",
      successHeading: "Fuaireamar do tharraingt siar",
      successBody: "Fuaireamar do tharraingt siar ar {date} ag {time} agus sheolamar admh\xE1il chuig {email}. Seice\xE1lfaidh an siopa \xED agus d\xE9anfaidh s\xE9 teagmh\xE1il leat faoi na ch\xE9ad ch\xE9imeanna eile.",
      successNoReceipt: "Fuaireamar do tharraingt siar ar {date} ag {time}, ach n\xEDorbh fh\xE9idir linn admh\xE1il a sheoladh chuig {email}. S\xE1bh\xE1il n\xF3 priont\xE1il an leathanach seo anois: is \xE9 do dheimhni\xFA \xE9 agus taispe\xE1nann s\xE9 na sonra\xED a sheol t\xFA. Seice\xE1lfaidh an siopa do tharraingt siar agus d\xE9anfaidh s\xE9 teagmh\xE1il leat faoi na ch\xE9ad ch\xE9imeanna eile.",
      reference: "Tagairt",
      failure: "N\xEDorbh fh\xE9idir do tharraingt siar a sheoladh. Bain triail eile as, n\xF3 d\xE9an teagmh\xE1il leis an siopa go d\xEDreach.",
      pickerLooking: "Earra\xED d'ordaithe \xE1 lorg...",
      pickerFound: "T\xE1 earra\xED d'ordaithe liostaithe th\xEDos.",
      pickerNone: "N\xEDorbh fh\xE9idir linn earra\xED an ordaithe seo a thaispe\xE1int. D\xE9an cur s\xEDos orthu th\xEDos, n\xF3 f\xE1g an r\xE9imse folamh don ord\xFA ar fad.",
      pickerHint: "Cuir tic leis na hearra\xED at\xE1 \xE1 dtabhairt ar ais agat. N\xE1 cuir tic le haon cheann chun tarraingt siar \xF3n ord\xFA ar fad.",
      quantity: "L\xEDon",
      pickerExcluded: "Eisiata \xF3n gceart chun tarraingt siar ag an siopa.",
      details: "Faisn\xE9is bhreise",
      detailsHint: "Aon rud eile is mian leat a insint don siopa. N\xED g\xE1 duit c\xFAis a thabhairt leis an tarraingt siar.",
      periodNote: "Tugann an siopa seo {days} l\xE1 duit \xF3n uair a fhaigheann t\xFA d'ord\xFA chun tarraingt siar.",
      lawNote: "Is f\xE9idir leat tarraingt siar laistigh de {days} l\xE1 \xF3n uair a fhaigheann t\xFA d'ord\xFA.",
      orderOptional: "Roghnach m\xE1 \xFAs\xE1ideann t\xFA seoladh r\xEDomhphoist d'ordaithe.",
      exclusionNote: "Eisiann an siopa seo roinnt earra\xED \xF3n gceart chun tarraingt siar: {list}. M\xE1 cheapann t\xFA go bhfuil s\xE9 seo m\xEDcheart i gc\xE1s d'earra, is f\xE9idir leat do tharraingt siar a sheoladh f\xF3s, agus seice\xE1lfaidh an siopa \xED.",
      privacyNote: "F\xE9ach ar \xE1r {link}.",
      privacyLink: "bhf\xF3gra pr\xEDobh\xE1ideachais",
      safetyHeading: "Faisn\xE9is faoi sh\xE1bh\xE1ilteacht an t\xE1irge",
      manufacturer: "Monar\xF3ir",
      responsiblePerson: "Duine freagrach san Aontas",
      identifiers: "Sainaithint an t\xE1irge",
      warnings: "Rabhaidh agus faisn\xE9is s\xE1bh\xE1ilteachta",
      safetySummary: "S\xE1bh\xE1ilteacht an t\xE1irge (monar\xF3ir: {name})",
      hazardHeading: "Lip\xE9ad\xFA guaise",
      hazardStatements: "R\xE1itis ghuaise",
      precautions: "R\xE1itis r\xE9amhch\xFAraim",
      dataInfo: "Sonra\xED a bhail\xEDonn an t\xE1irge seo",
      dataInfoLink: "Faisn\xE9is an mhonar\xF3ra faoi shonra\xED"
    },
    hr: {
      withdrawHeading: "Odustanak od ugovora",
      withdrawIntro: "Ovim obrascem odustajete od kupnje. Ne morate navesti razlog. Polja ozna\u010Dena sa * su obvezna.",
      name: "Ime i prezime",
      email: "Adresa e-po\u0161te",
      order: "Broj narud\u017Ebe",
      orderDate: "Datum narud\u017Ebe",
      items: "Artikli koje vra\u0107ate",
      itemsHint: "Ostavite prazno ako odustajete od cijele narud\u017Ebe.",
      errorSummary: "Ispravite sljede\u0107e:",
      errRequired: "{field}: ispunite ovo polje.",
      errEmail: "Unesite valjanu adresu e-po\u0161te.",
      sending: "Slanje...",
      successHeading: "Primili smo va\u0161 odustanak",
      successBody: "Va\u0161 odustanak primili smo {date} u {time} i poslali potvrdu primitka na {email}. Trgovina \u0107e ga provjeriti i javiti vam se u vezi sa sljede\u0107im koracima.",
      successNoReceipt: "Va\u0161 odustanak primili smo {date} u {time}, ali nismo mogli poslati potvrdu primitka na {email}. Spremite ili ispi\u0161ite ovu stranicu sada: ona je va\u0161a potvrda i prikazuje podatke koje ste poslali. Trgovina \u0107e provjeriti va\u0161 odustanak i javiti vam se u vezi sa sljede\u0107im koracima.",
      reference: "Referentni broj",
      failure: "Va\u0161 odustanak nije bilo mogu\u0107e poslati. Poku\u0161ajte ponovno ili se izravno obratite trgovini.",
      pickerLooking: "Tra\u017Eimo artikle iz va\u0161e narud\u017Ebe...",
      pickerFound: "Artikli iz va\u0161e narud\u017Ebe navedeni su u nastavku.",
      pickerNone: "Nismo mogli prikazati artikle ove narud\u017Ebe. Opi\u0161ite ih u nastavku ili ostavite polje prazno za cijelu narud\u017Ebu.",
      pickerHint: "Ozna\u010Dite artikle koje vra\u0107ate. Ako ni\u0161ta ne ozna\u010Dite, odustajete od cijele narud\u017Ebe.",
      quantity: "Koli\u010Dina",
      pickerExcluded: "Trgovina je ovaj artikl isklju\u010Dila iz prava na odustanak.",
      details: "Dodatne informacije",
      detailsHint: "Sve ostalo \u0161to \u017Eelite re\u0107i trgovini. Odustanak ne morate obrazlo\u017Eiti.",
      periodNote: "Ova trgovina daje vam {days} dana od primitka narud\u017Ebe za odustanak.",
      lawNote: "Mo\u017Eete odustati u roku od {days} dana od primitka narud\u017Ebe.",
      orderOptional: "Nije obvezno ako koristite adresu e-po\u0161te iz narud\u017Ebe.",
      exclusionNote: "Ova trgovina isklju\u010Duje neke artikle iz prava na odustanak: {list}. Ako smatrate da se to ne odnosi na va\u0161 artikl, svejedno mo\u017Eete poslati odustanak, a trgovina \u0107e ga provjeriti.",
      privacyNote: "Pogledajte na\u0161u {link}.",
      privacyLink: "obavijest o privatnosti",
      safetyHeading: "Informacije o sigurnosti proizvoda",
      manufacturer: "Proizvo\u0111a\u010D",
      responsiblePerson: "Odgovorna osoba u EU-u",
      identifiers: "Identifikacija proizvoda",
      warnings: "Upozorenja i sigurnosne informacije",
      safetySummary: "Sigurnost proizvoda (proizvo\u0111a\u010D: {name})",
      hazardHeading: "Ozna\u010Divanje opasnosti",
      hazardStatements: "Oznake upozorenja",
      precautions: "Oznake obavijesti",
      dataInfo: "Podaci koje ovaj proizvod prikuplja",
      dataInfoLink: "Informacije proizvo\u0111a\u010Da o podacima"
    },
    hu: {
      withdrawHeading: "El\xE1ll\xE1s a szerz\u0151d\xE9st\u0151l",
      withdrawIntro: "Ezzel az \u0171rlappal el\xE1llhat a v\xE1s\xE1rl\xE1st\xF3l. Indokl\xE1s nem sz\xFCks\xE9ges. A *-gal jel\xF6lt mez\u0151k kit\xF6lt\xE9se k\xF6telez\u0151.",
      name: "N\xE9v",
      email: "E-mail-c\xEDm",
      order: "Rendel\xE9ssz\xE1m",
      orderDate: "Rendel\xE9s d\xE1tuma",
      items: "Visszak\xFCld\xF6tt term\xE9kek",
      itemsHint: "Hagyja \xFCresen, ha a teljes rendel\xE9st\u0151l el\xE1ll.",
      errorSummary: "K\xE9rj\xFCk, jav\xEDtsa a k\xF6vetkez\u0151ket:",
      errRequired: "{field}: k\xE9rj\xFCk, t\xF6ltse ki ezt a mez\u0151t.",
      errEmail: "Adjon meg \xE9rv\xE9nyes e-mail-c\xEDmet.",
      sending: "K\xFCld\xE9s...",
      successHeading: "El\xE1ll\xE1s\xE1t megkaptuk",
      successBody: "El\xE1ll\xE1s\xE1t {date} {time} \xF3rakor megkaptuk, \xE9s visszaigazol\xE1st k\xFCldt\xFCnk a(z) {email} c\xEDmre. Az \xFCzlet megvizsg\xE1lja, \xE9s felveszi \xD6nnel a kapcsolatot a tov\xE1bbi l\xE9p\xE9sekr\u0151l.",
      successNoReceipt: "El\xE1ll\xE1s\xE1t {date} {time} \xF3rakor megkaptuk, de a visszaigazol\xE1st nem siker\xFClt elk\xFCldeni a(z) {email} c\xEDmre. K\xE9rj\xFCk, most mentse el vagy nyomtassa ki ezt az oldalt: ez az \xD6n visszaigazol\xE1sa, \xE9s tartalmazza az elk\xFCld\xF6tt adatokat. Az \xFCzlet megvizsg\xE1lja el\xE1ll\xE1s\xE1t, \xE9s felveszi \xD6nnel a kapcsolatot a tov\xE1bbi l\xE9p\xE9sekr\u0151l.",
      reference: "Hivatkoz\xE1si sz\xE1m",
      failure: "El\xE1ll\xE1s\xE1t nem siker\xFClt elk\xFCldeni. Pr\xF3b\xE1lja \xFAjra, vagy forduljon k\xF6zvetlen\xFCl az \xFCzlethez.",
      pickerLooking: "Rendel\xE9se term\xE9keinek keres\xE9se...",
      pickerFound: "Rendel\xE9se term\xE9kei al\xE1bb l\xE1that\xF3k.",
      pickerNone: "A rendel\xE9s term\xE9keit nem siker\xFClt megjelen\xEDteni. \xCDrja le \u0151ket al\xE1bb, vagy hagyja \xFCresen a mez\u0151t a teljes rendel\xE9shez.",
      pickerHint: "Jel\xF6lje be a visszak\xFCld\xF6tt term\xE9keket. Ha semmit sem jel\xF6l be, a teljes rendel\xE9st\u0151l el\xE1ll.",
      quantity: "Mennyis\xE9g",
      pickerExcluded: "Az \xFCzlet kiz\xE1rta az el\xE1ll\xE1si jogb\xF3l.",
      details: "Tov\xE1bbi inform\xE1ci\xF3",
      detailsHint: "B\xE1rmi m\xE1s, amit k\xF6z\xF6lni szeretne az \xFCzlettel. Az el\xE1ll\xE1st nem kell indokolnia.",
      periodNote: "Ez az \xFCzlet a rendel\xE9s k\xE9zhezv\xE9tel\xE9t\u0151l sz\xE1m\xEDtott {days} napot biztos\xEDt az el\xE1ll\xE1sra.",
      lawNote: "A rendel\xE9s k\xE9zhezv\xE9tel\xE9t\u0151l sz\xE1m\xEDtott {days} napon bel\xFCl \xE1llhat el.",
      orderOptional: "Nem k\xF6telez\u0151, ha a rendel\xE9sn\xE9l haszn\xE1lt e-mail-c\xEDmet adja meg.",
      exclusionNote: "Ez az \xFCzlet egyes term\xE9keket kiz\xE1r az el\xE1ll\xE1si jogb\xF3l: {list}. Ha \xFAgy gondolja, hogy ez az \xD6n term\xE9k\xE9re nem vonatkozik, el\xE1ll\xE1s\xE1t ennek ellen\xE9re elk\xFCldheti, \xE9s az \xFCzlet megvizsg\xE1lja.",
      privacyNote: "K\xE9rj\xFCk, olvassa el {link}.",
      privacyLink: "adatv\xE9delmi t\xE1j\xE9koztat\xF3nkat",
      safetyHeading: "Term\xE9kbiztons\xE1gi inform\xE1ci\xF3k",
      manufacturer: "Gy\xE1rt\xF3",
      responsiblePerson: "Felel\u0151s szem\xE9ly az EU-ban",
      identifiers: "Term\xE9kazonos\xEDt\xE1s",
      warnings: "Figyelmeztet\xE9sek \xE9s biztons\xE1gi inform\xE1ci\xF3k",
      safetySummary: "Term\xE9kbiztons\xE1g (gy\xE1rt\xF3: {name})",
      hazardHeading: "Vesz\xE9lyjel\xF6l\xE9s",
      hazardStatements: "Figyelmeztet\u0151 mondatok",
      precautions: "\xD3vint\xE9zked\xE9sre vonatkoz\xF3 mondatok",
      dataInfo: "A term\xE9k \xE1ltal gy\u0171jt\xF6tt adatok",
      dataInfoLink: "A gy\xE1rt\xF3 t\xE1j\xE9koztat\xF3ja az adatokr\xF3l"
    },
    lt: {
      withdrawHeading: "Sutarties atsisakymas",
      withdrawIntro: "\u0160ia forma galite atsisakyti pirkimo. Prie\u017Easties nurodyti nereikia. Laukai, pa\u017Eym\u0117ti *, yra privalomi.",
      name: "Vardas ir pavard\u0117",
      email: "El. pa\u0161to adresas",
      order: "U\u017Esakymo numeris",
      orderDate: "U\u017Esakymo data",
      items: "Gr\u0105\u017Einamos prek\u0117s",
      itemsHint: "Palikite tu\u0161\u010Di\u0105, jei atsisakote viso u\u017Esakymo.",
      errorSummary: "Pataisykite \u0161iuos laukus:",
      errRequired: "{field}: u\u017Epildykite \u0161\u012F lauk\u0105.",
      errEmail: "\u012Eveskite galiojant\u012F el. pa\u0161to adres\u0105.",
      sending: "Siun\u010Diama...",
      successHeading: "J\u016Bs\u0173 atsisakym\u0105 gavome",
      successBody: "J\u016Bs\u0173 atsisakym\u0105 gavome {date} {time} ir i\u0161siunt\u0117me patvirtinim\u0105 adresu {email}. Parduotuv\u0117 j\u012F per\u017Ei\u016Br\u0117s ir susisieks su jumis d\u0117l tolesni\u0173 veiksm\u0173.",
      successNoReceipt: "J\u016Bs\u0173 atsisakym\u0105 gavome {date} {time}, ta\u010Diau nepavyko i\u0161si\u0173sti patvirtinimo adresu {email}. I\u0161saugokite arba atsispausdinkite \u0161\u012F puslap\u012F dabar: tai j\u016Bs\u0173 patvirtinimas su j\u016Bs\u0173 pateiktais duomenimis. Parduotuv\u0117 per\u017Ei\u016Br\u0117s j\u016Bs\u0173 atsisakym\u0105 ir susisieks su jumis d\u0117l tolesni\u0173 veiksm\u0173.",
      reference: "Nuorodos numeris",
      failure: "J\u016Bs\u0173 atsisakymo nepavyko i\u0161si\u0173sti. Bandykite dar kart\u0105 arba kreipkit\u0117s tiesiai \u012F parduotuv\u0119.",
      pickerLooking: "Ie\u0161kome j\u016Bs\u0173 u\u017Esakymo preki\u0173...",
      pickerFound: "J\u016Bs\u0173 u\u017Esakymo prek\u0117s nurodytos \u017Eemiau.",
      pickerNone: "\u0160io u\u017Esakymo preki\u0173 parodyti nepavyko. Apra\u0161ykite jas \u017Eemiau arba palikite lauk\u0105 tu\u0161\u010Di\u0105, jei tai visas u\u017Esakymas.",
      pickerHint: "Pa\u017Eym\u0117kite gr\u0105\u017Einamas prekes. Nieko nepa\u017Eym\u0117j\u0119 atsisakysite viso u\u017Esakymo.",
      quantity: "Kiekis",
      pickerExcluded: "Parduotuv\u0117 \u0161iai prekei atsisakymo teis\u0117s netaiko.",
      details: "Papildoma informacija",
      detailsHint: "Viskas, k\u0105 dar norite prane\u0161ti parduotuvei. Atsisakymo pagr\u012Fsti nereikia.",
      periodNote: "\u0160i parduotuv\u0117 suteikia jums {days} d. nuo u\u017Esakymo gavimo sutarties atsisakyti.",
      lawNote: "Sutarties galite atsisakyti per {days} d. nuo u\u017Esakymo gavimo.",
      orderOptional: "Neprivaloma, jei nurodote u\u017Esakymo el. pa\u0161to adres\u0105.",
      exclusionNote: "\u0160i parduotuv\u0117 kai kurioms prek\u0117ms atsisakymo teis\u0117s netaiko: {list}. Jei manote, kad tai netinka j\u016Bs\u0173 prekei, vis tiek galite i\u0161si\u0173sti atsisakym\u0105, ir parduotuv\u0117 j\u012F per\u017Ei\u016Br\u0117s.",
      privacyNote: "Susipa\u017Einkite su m\u016Bs\u0173 {link}.",
      privacyLink: "privatumo prane\u0161imu",
      safetyHeading: "Informacija apie gaminio saug\u0105",
      manufacturer: "Gamintojas",
      responsiblePerson: "Atsakingas asmuo ES",
      identifiers: "Gaminio identifikavimas",
      warnings: "\u012Esp\u0117jimai ir saugos informacija",
      safetySummary: "Gaminio sauga (gamintojas: {name})",
      hazardHeading: "Pavoj\u0173 \u017Eenklinimas",
      hazardStatements: "Pavojingumo fraz\u0117s",
      precautions: "Atsargumo fraz\u0117s",
      dataInfo: "Duomenys, kuriuos renka \u0161is gaminys",
      dataInfoLink: "Gamintojo informacija apie duomenis"
    },
    lv: {
      withdrawHeading: "Atteikties no l\u012Bguma",
      withdrawIntro: "Izmantojiet \u0161o veidlapu, lai atteiktos no pirkuma. Iemesls nav j\u0101nor\u0101da. Ar * atz\u012Bm\u0113tie lauki ir oblig\u0101ti.",
      name: "V\u0101rds, uzv\u0101rds",
      email: "E-pasta adrese",
      order: "Pas\u016Bt\u012Bjuma numurs",
      orderDate: "Pas\u016Bt\u012Bjuma datums",
      items: "Preces, ko atdodat atpaka\u013C",
      itemsHint: "Atst\u0101jiet tuk\u0161u, lai atteiktos no visa pas\u016Bt\u012Bjuma.",
      errorSummary: "L\u016Bdzu, izlabojiet:",
      errRequired: "{field}: l\u016Bdzu, aizpildiet \u0161o lauku.",
      errEmail: "Ievadiet der\u012Bgu e-pasta adresi.",
      sending: "S\u016Bta...",
      successHeading: "J\u016Bsu atteikums ir sa\u0146emts",
      successBody: "M\u0113s sa\u0146\u0113m\u0101m j\u016Bsu atteikumu {date} plkst. {time} un nos\u016Bt\u012Bj\u0101m apstiprin\u0101jumu uz {email}. Veikals to izskat\u012Bs un sazin\u0101sies ar jums par turpm\u0101kaj\u0101m darb\u012Bb\u0101m.",
      successNoReceipt: "M\u0113s sa\u0146\u0113m\u0101m j\u016Bsu atteikumu {date} plkst. {time}, bet nevar\u0113j\u0101m nos\u016Bt\u012Bt apstiprin\u0101jumu uz {email}. L\u016Bdzu, saglab\u0101jiet vai izdruk\u0101jiet \u0161o lapu tagad: t\u0101 ir j\u016Bsu apstiprin\u0101jums un par\u0101da j\u016Bsu nos\u016Bt\u012Btos datus. Veikals izskat\u012Bs j\u016Bsu atteikumu un sazin\u0101sies ar jums par turpm\u0101kaj\u0101m darb\u012Bb\u0101m.",
      reference: "Atsauce",
      failure: "J\u016Bsu atteikumu neizdev\u0101s nos\u016Bt\u012Bt. M\u0113\u0123iniet v\u0113lreiz vai sazinieties ar veikalu tie\u0161i, lai atteiktos.",
      pickerLooking: "Mekl\u0113jam j\u016Bsu pas\u016Bt\u012Bjuma preces...",
      pickerFound: "J\u016Bsu pas\u016Bt\u012Bjuma preces ir nor\u0101d\u012Btas zem\u0101k.",
      pickerNone: "\u0160\u012B pas\u016Bt\u012Bjuma preces neizdev\u0101s par\u0101d\u012Bt. Aprakstiet t\u0101s zem\u0101k vai atst\u0101jiet lauku tuk\u0161u visam pas\u016Bt\u012Bjumam.",
      pickerHint: "Atz\u012Bm\u0113jiet preces, ko atdodat atpaka\u013C. Neatz\u012Bm\u0113jiet nevienu, lai atteiktos no visa pas\u016Bt\u012Bjuma.",
      quantity: "Daudzums",
      pickerExcluded: "Veikals \u0161o preci ir izsl\u0113dzis no atteikuma ties\u012Bb\u0101m.",
      details: "Papildu inform\u0101cija",
      detailsHint: "Viss cits, ko v\u0113laties pateikt veikalam. Atteikums nav j\u0101pamato.",
      periodNote: "\u0160is veikals jums dod {days} dienas no pas\u016Bt\u012Bjuma sa\u0146em\u0161anas, lai atteiktos.",
      lawNote: "J\u016Bs varat atteikties {days} dienu laik\u0101 no pas\u016Bt\u012Bjuma sa\u0146em\u0161anas.",
      orderOptional: "Nav oblig\u0101ti, ja izmantojat pas\u016Bt\u012Bjuma e-pasta adresi.",
      exclusionNote: "\u0160is veikals da\u017Eas preces izsl\u0113dz no atteikuma ties\u012Bb\u0101m: {list}. Ja uzskat\u0101t, ka tas uz j\u016Bsu preci neattiecas, varat tom\u0113r nos\u016Bt\u012Bt atteikumu, un veikals to izskat\u012Bs.",
      privacyNote: "L\u016Bdzu, iepaz\u012Bstieties ar m\u016Bsu {link}.",
      privacyLink: "priv\u0101tuma pazi\u0146ojumu",
      safetyHeading: "Inform\u0101cija par produkta dro\u0161umu",
      manufacturer: "Ra\u017Eot\u0101js",
      responsiblePerson: "Atbild\u012Bg\u0101 persona ES",
      identifiers: "Produkta identifik\u0101cija",
      warnings: "Br\u012Bdin\u0101jumi un dro\u0161uma inform\u0101cija",
      safetySummary: "Produkta dro\u0161ums (ra\u017Eot\u0101js: {name})",
      hazardHeading: "B\u012Bstam\u012Bbas mar\u0137\u0113jums",
      hazardStatements: "B\u012Bstam\u012Bbas apz\u012Bm\u0113jumi",
      precautions: "Dro\u0161\u012Bbas pras\u012Bbu apz\u012Bm\u0113jumi",
      dataInfo: "Dati, ko v\u0101c \u0161is produkts",
      dataInfoLink: "Ra\u017Eot\u0101ja inform\u0101cija par datiem"
    },
    mt: {
      withdrawHeading: "Irtira mill-kuntratt tieg\u0127ek",
      withdrawIntro: "U\u017Ca din il-formola biex tirtira mix-xiri tieg\u0127ek. M'g\u0127andekx b\u017Conn tag\u0127ti ra\u0121uni. L-oqsma mmarkati b'* huma obbligatorji.",
      name: "Isem",
      email: "Indirizz tal-email",
      order: "Numru tal-ordni",
      orderDate: "Data tal-ordni",
      items: "O\u0121\u0121etti li qed tirritorna",
      itemsHint: "\u0126allih vojt biex tirtira mill-ordni kollha.",
      errorSummary: "Jekk jog\u0127\u0121bok ikkore\u0121i dan li \u0121ej:",
      errRequired: "{field}: jekk jog\u0127\u0121bok imla dan il-qasam.",
      errEmail: "Da\u0127\u0127al indirizz tal-email validu.",
      sending: "Qed jintbag\u0127at...",
      successHeading: "Ir\u010Bevejna r-re\u010Bess tieg\u0127ek",
      successBody: "Ir\u010Bevejna r-re\u010Bess tieg\u0127ek fi {date} fil-{time} u bg\u0127atna r\u010Bevuta lil {email}. Il-\u0127anut se ji\u010B\u010Bekkjah u jikkuntattjak dwar il-passi li jmiss.",
      successNoReceipt: "Ir\u010Bevejna r-re\u010Bess tieg\u0127ek fi {date} fil-{time}, i\u017Cda ma stajniex nibag\u0127tu r\u010Bevuta lil {email}. Jekk jog\u0127\u0121bok issejvja jew stampa din il-pa\u0121na issa: hija l-konferma tieg\u0127ek u turi d-dettalji li bg\u0127att. Il-\u0127anut se ji\u010B\u010Bekkja r-re\u010Bess tieg\u0127ek u jikkuntattjak dwar il-passi li jmiss.",
      reference: "Referenza",
      failure: "Ir-re\u010Bess tieg\u0127ek ma setax jintbag\u0127at. Er\u0121a' pprova, jew ikkuntattja l-\u0127anut direttament.",
      pickerLooking: "Qed infittxu l-o\u0121\u0121etti tal-ordni tieg\u0127ek...",
      pickerFound: "L-o\u0121\u0121etti tal-ordni tieg\u0127ek huma elenkati hawn ta\u0127t.",
      pickerNone: "Ma stajniex nuru l-o\u0121\u0121etti ta' din l-ordni. Iddeskrivihom hawn ta\u0127t, jew \u0127alli l-qasam vojt g\u0127all-ordni kollha.",
      pickerHint: "Immarka l-o\u0121\u0121etti li qed tirritorna. Timmarka xejn biex tirtira mill-ordni kollha.",
      quantity: "Kwantit\xE0",
      pickerExcluded: "Esklu\u017C mid-dritt ta' re\u010Bess mill-\u0127anut.",
      details: "Informazzjoni addizzjonali",
      detailsHint: "Kull \u0127a\u0121a o\u0127ra li trid tg\u0127id lill-\u0127anut. M'g\u0127andekx b\u017Conn tag\u0127ti ra\u0121uni g\u0127ar-re\u010Bess.",
      periodNote: "Dan il-\u0127anut jag\u0127tik {days} jum minn meta tir\u010Bievi l-ordni biex tirtira.",
      lawNote: "Tista' tirtira fi \u017Cmien {days} jum minn meta tir\u010Bievi l-ordni.",
      orderOptional: "Mhux obbligatorju jekk tu\u017Ca l-indirizz tal-email tal-ordni tieg\u0127ek.",
      exclusionNote: "Dan il-\u0127anut jeskludi xi o\u0121\u0121etti mid-dritt ta' re\u010Bess: {list}. Jekk ta\u0127seb li dan mhux korrett g\u0127all-o\u0121\u0121ett tieg\u0127ek, xorta tista' tibg\u0127at ir-re\u010Bess tieg\u0127ek, u l-\u0127anut se ji\u010B\u010Bekkjah.",
      privacyNote: "Jekk jog\u0127\u0121bok ara l-{link}.",
      privacyLink: "avvi\u017C ta' privatezza tag\u0127na",
      safetyHeading: "Informazzjoni dwar is-sikurezza tal-prodott",
      manufacturer: "Manifattur",
      responsiblePerson: "Persuna responsabbli fl-UE",
      identifiers: "Identifikazzjoni tal-prodott",
      warnings: "Twissijiet u informazzjoni dwar is-sikurezza",
      safetySummary: "Sikurezza tal-prodott (manifattur: {name})",
      hazardHeading: "Tikkettar tal-periklu",
      hazardStatements: "Dikjarazzjonijiet ta' periklu",
      precautions: "Dikjarazzjonijiet ta' prekawzjoni",
      dataInfo: "Data li ji\u0121bor dan il-prodott",
      dataInfoLink: "Informazzjoni tal-manifattur dwar id-data"
    },
    pl: {
      withdrawHeading: "Odst\u0105pienie od umowy",
      withdrawIntro: "Skorzystaj z tego formularza, aby odst\u0105pi\u0107 od zakupu. Nie musisz podawa\u0107 przyczyny. Pola oznaczone * s\u0105 wymagane.",
      name: "Imi\u0119 i nazwisko",
      email: "Adres e-mail",
      order: "Numer zam\xF3wienia",
      orderDate: "Data zam\xF3wienia",
      items: "Zwracane produkty",
      itemsHint: "Pozostaw puste, aby odst\u0105pi\u0107 od ca\u0142ego zam\xF3wienia.",
      errorSummary: "Popraw nast\u0119puj\u0105ce pola:",
      errRequired: "{field}: wype\u0142nij to pole.",
      errEmail: "Podaj prawid\u0142owy adres e-mail.",
      sending: "Wysy\u0142anie...",
      successHeading: "Otrzymali\u015Bmy Twoje o\u015Bwiadczenie o odst\u0105pieniu",
      successBody: "Otrzymali\u015Bmy Twoje o\u015Bwiadczenie o odst\u0105pieniu {date} o {time} i wys\u0142ali\u015Bmy potwierdzenie na adres {email}. Sklep je sprawdzi i skontaktuje si\u0119 z Tob\u0105 w sprawie dalszych krok\xF3w.",
      successNoReceipt: "Otrzymali\u015Bmy Twoje o\u015Bwiadczenie o odst\u0105pieniu {date} o {time}, ale nie uda\u0142o si\u0119 wys\u0142a\u0107 potwierdzenia na adres {email}. Zapisz lub wydrukuj teraz t\u0119 stron\u0119: to Twoje potwierdzenie z danymi, kt\xF3re wys\u0142a\u0142e\u015B. Sklep sprawdzi Twoje o\u015Bwiadczenie i skontaktuje si\u0119 z Tob\u0105 w sprawie dalszych krok\xF3w.",
      reference: "Numer referencyjny",
      failure: "Nie uda\u0142o si\u0119 wys\u0142a\u0107 o\u015Bwiadczenia o odst\u0105pieniu. Spr\xF3buj ponownie lub skontaktuj si\u0119 bezpo\u015Brednio ze sklepem, aby odst\u0105pi\u0107 od umowy.",
      pickerLooking: "Wyszukiwanie produkt\xF3w z Twojego zam\xF3wienia...",
      pickerFound: "Produkty z Twojego zam\xF3wienia s\u0105 wymienione poni\u017Cej.",
      pickerNone: "Nie uda\u0142o si\u0119 wy\u015Bwietli\u0107 produkt\xF3w z tego zam\xF3wienia. Opisz je poni\u017Cej lub pozostaw pole puste, aby obj\u0105\u0107 ca\u0142e zam\xF3wienie.",
      pickerHint: "Zaznacz zwracane produkty. Nie zaznaczaj \u017Cadnego, aby odst\u0105pi\u0107 od ca\u0142ego zam\xF3wienia.",
      quantity: "Ilo\u015B\u0107",
      pickerExcluded: "Wy\u0142\u0105czone przez sklep z prawa odst\u0105pienia.",
      details: "Dodatkowe informacje",
      detailsHint: "Wszystko, co jeszcze chcesz przekaza\u0107 sklepowi. Nie musisz uzasadnia\u0107 odst\u0105pienia.",
      periodNote: "Ten sklep daje Ci {days} dni od otrzymania zam\xF3wienia na odst\u0105pienie od umowy.",
      lawNote: "Mo\u017Cesz odst\u0105pi\u0107 od umowy w ci\u0105gu {days} dni od otrzymania zam\xF3wienia.",
      orderOptional: "Opcjonalne, je\u015Bli podasz adres e-mail z zam\xF3wienia.",
      exclusionNote: "Ten sklep wy\u0142\u0105cza niekt\xF3re produkty z prawa odst\u0105pienia: {list}. Je\u015Bli uwa\u017Casz, \u017Ce nie dotyczy to Twojego produktu, mo\u017Cesz mimo to wys\u0142a\u0107 o\u015Bwiadczenie, a sklep je sprawdzi.",
      privacyNote: "Zapoznaj si\u0119 z nasz\u0105 {link}.",
      privacyLink: "informacj\u0105 o prywatno\u015Bci",
      safetyHeading: "Informacje o bezpiecze\u0144stwie produktu",
      manufacturer: "Producent",
      responsiblePerson: "Osoba odpowiedzialna w UE",
      identifiers: "Identyfikacja produktu",
      warnings: "Ostrze\u017Cenia i informacje dotycz\u0105ce bezpiecze\u0144stwa",
      safetySummary: "Bezpiecze\u0144stwo produktu (producent: {name})",
      hazardHeading: "Oznakowanie zagro\u017Ce\u0144",
      hazardStatements: "Zwroty wskazuj\u0105ce rodzaj zagro\u017Cenia",
      precautions: "Zwroty wskazuj\u0105ce \u015Brodki ostro\u017Cno\u015Bci",
      dataInfo: "Dane zbierane przez ten produkt",
      dataInfoLink: "Informacje producenta o danych"
    },
    pt: {
      withdrawHeading: "Retratar-se do seu contrato",
      withdrawIntro: "Utilize este formul\xE1rio para se retratar da sua compra. N\xE3o precisa de indicar qualquer motivo. Os campos marcados com * s\xE3o obrigat\xF3rios.",
      name: "Nome",
      email: "Endere\xE7o de e-mail",
      order: "N\xFAmero da encomenda",
      orderDate: "Data da encomenda",
      items: "Artigos que devolve",
      itemsHint: "Deixe em branco para se retratar de toda a encomenda.",
      errorSummary: "Corrija o seguinte:",
      errRequired: "{field}: preencha este campo.",
      errEmail: "Introduza um endere\xE7o de e-mail v\xE1lido.",
      sending: "A enviar...",
      successHeading: "Recebemos a sua retrata\xE7\xE3o",
      successBody: "Recebemos a sua retrata\xE7\xE3o em {date} \xE0s {time} e envi\xE1mos um aviso de rece\xE7\xE3o para {email}. A loja ir\xE1 analis\xE1-la e contact\xE1-lo sobre os pr\xF3ximos passos.",
      successNoReceipt: "Recebemos a sua retrata\xE7\xE3o em {date} \xE0s {time}, mas n\xE3o foi poss\xEDvel enviar um aviso de rece\xE7\xE3o para {email}. Guarde ou imprima esta p\xE1gina agora: \xE9 a sua confirma\xE7\xE3o e mostra os dados que enviou. A loja ir\xE1 analisar a sua retrata\xE7\xE3o e contact\xE1-lo sobre os pr\xF3ximos passos.",
      reference: "Refer\xEAncia",
      failure: "N\xE3o foi poss\xEDvel enviar a sua retrata\xE7\xE3o. Tente novamente ou contacte diretamente a loja para se retratar.",
      pickerLooking: "A procurar os artigos da sua encomenda...",
      pickerFound: "Os artigos da sua encomenda est\xE3o indicados abaixo.",
      pickerNone: "N\xE3o foi poss\xEDvel mostrar os artigos desta encomenda. Descreva-os abaixo ou deixe o campo em branco para toda a encomenda.",
      pickerHint: "Assinale os artigos que devolve. N\xE3o assinale nenhum para se retratar de toda a encomenda.",
      quantity: "Quantidade",
      pickerExcluded: "Exclu\xEDdo da retrata\xE7\xE3o pela loja.",
      details: "Informa\xE7\xF5es adicionais",
      detailsHint: "Qualquer outra coisa que queira dizer \xE0 loja. N\xE3o precisa de justificar a retrata\xE7\xE3o.",
      periodNote: "Esta loja d\xE1-lhe {days} dias a contar da rece\xE7\xE3o da encomenda para se retratar.",
      lawNote: "Pode retratar-se no prazo de {days} dias a contar da rece\xE7\xE3o da encomenda.",
      orderOptional: "Opcional se utilizar o endere\xE7o de e-mail da sua encomenda.",
      exclusionNote: "Esta loja exclui alguns artigos da retrata\xE7\xE3o: {list}. Se considerar que isto n\xE3o se aplica ao seu artigo, pode enviar mesmo assim a sua retrata\xE7\xE3o e a loja ir\xE1 analis\xE1-la.",
      privacyNote: "Consulte o nosso {link}.",
      privacyLink: "aviso de privacidade",
      safetyHeading: "Informa\xE7\xF5es de seguran\xE7a do produto",
      manufacturer: "Fabricante",
      responsiblePerson: "Pessoa respons\xE1vel na UE",
      identifiers: "Identifica\xE7\xE3o do produto",
      warnings: "Advert\xEAncias e informa\xE7\xF5es de seguran\xE7a",
      safetySummary: "Seguran\xE7a do produto (fabricante: {name})",
      hazardHeading: "Rotulagem de perigo",
      hazardStatements: "Advert\xEAncias de perigo",
      precautions: "Recomenda\xE7\xF5es de prud\xEAncia",
      dataInfo: "Dados recolhidos por este produto",
      dataInfoLink: "Informa\xE7\xF5es do fabricante sobre os dados"
    },
    ro: {
      withdrawHeading: "Retragerea din contract",
      withdrawIntro: "Folosi\u021Bi acest formular pentru a v\u0103 retrage din cump\u0103rare. Nu trebuie s\u0103 indica\u021Bi niciun motiv. C\xE2mpurile marcate cu * sunt obligatorii.",
      name: "Nume",
      email: "Adres\u0103 de e-mail",
      order: "Num\u0103rul comenzii",
      orderDate: "Data comenzii",
      items: "Produsele pe care le returna\u021Bi",
      itemsHint: "L\u0103sa\u021Bi gol pentru a v\u0103 retrage din \xEEntreaga comand\u0103.",
      errorSummary: "V\u0103 rug\u0103m s\u0103 corecta\u021Bi urm\u0103toarele:",
      errRequired: "{field}: completa\u021Bi acest c\xE2mp.",
      errEmail: "Introduce\u021Bi o adres\u0103 de e-mail valid\u0103.",
      sending: "Se trimite...",
      successHeading: "Am primit retragerea dumneavoastr\u0103",
      successBody: "Am primit retragerea dumneavoastr\u0103 pe {date} la ora {time} \u0219i am trimis o confirmare de primire la {email}. Magazinul o va verifica \u0219i v\u0103 va contacta cu privire la pa\u0219ii urm\u0103tori.",
      successNoReceipt: "Am primit retragerea dumneavoastr\u0103 pe {date} la ora {time}, dar nu am putut trimite o confirmare de primire la {email}. Salva\u021Bi sau imprima\u021Bi aceast\u0103 pagin\u0103 acum: este confirmarea dumneavoastr\u0103 \u0219i arat\u0103 datele trimise. Magazinul va verifica retragerea \u0219i v\u0103 va contacta cu privire la pa\u0219ii urm\u0103tori.",
      reference: "Referin\u021B\u0103",
      failure: "Retragerea dumneavoastr\u0103 nu a putut fi trimis\u0103. \xCEncerca\u021Bi din nou sau contacta\u021Bi direct magazinul.",
      pickerLooking: "C\u0103ut\u0103m produsele din comanda dumneavoastr\u0103...",
      pickerFound: "Produsele din comanda dumneavoastr\u0103 sunt afi\u0219ate mai jos.",
      pickerNone: "Nu am putut afi\u0219a produsele acestei comenzi. Descrie\u021Bi-le mai jos sau l\u0103sa\u021Bi c\xE2mpul gol pentru \xEEntreaga comand\u0103.",
      pickerHint: "Bifa\u021Bi produsele pe care le returna\u021Bi. Nu bifa\u021Bi nimic pentru a v\u0103 retrage din \xEEntreaga comand\u0103.",
      quantity: "Cantitate",
      pickerExcluded: "Exclus de magazin de la dreptul de retragere.",
      details: "Informa\u021Bii suplimentare",
      detailsHint: "Orice altceva dori\u021Bi s\u0103 comunica\u021Bi magazinului. Nu trebuie s\u0103 motiva\u021Bi retragerea.",
      periodNote: "Acest magazin v\u0103 acord\u0103 {days} zile de la primirea comenzii pentru a v\u0103 retrage.",
      lawNote: "V\u0103 pute\u021Bi retrage \xEEn termen de {days} zile de la primirea comenzii.",
      orderOptional: "Op\u021Bional dac\u0103 folosi\u021Bi adresa de e-mail din comand\u0103.",
      exclusionNote: "Acest magazin exclude unele produse de la dreptul de retragere: {list}. Dac\u0103 considera\u021Bi c\u0103 acest lucru nu este corect pentru produsul dumneavoastr\u0103, pute\u021Bi trimite totu\u0219i retragerea, iar magazinul o va verifica.",
      privacyNote: "Consulta\u021Bi {link}.",
      privacyLink: "nota noastr\u0103 de confiden\u021Bialitate",
      safetyHeading: "Informa\u021Bii privind siguran\u021Ba produsului",
      manufacturer: "Produc\u0103tor",
      responsiblePerson: "Persoana responsabil\u0103 \xEEn UE",
      identifiers: "Identificarea produsului",
      warnings: "Avertismente \u0219i informa\u021Bii de siguran\u021B\u0103",
      safetySummary: "Siguran\u021Ba produsului (produc\u0103tor: {name})",
      hazardHeading: "Etichetarea pericolelor",
      hazardStatements: "Fraze de pericol",
      precautions: "Fraze de precau\u021Bie",
      dataInfo: "Date colectate de acest produs",
      dataInfoLink: "Informa\u021Biile produc\u0103torului despre date"
    },
    sk: {
      withdrawHeading: "Odst\xFApenie od zmluvy",
      withdrawIntro: "T\xFDmto formul\xE1rom odst\xFApite od n\xE1kupu. Nemus\xEDte uv\xE1dza\u0165 d\xF4vod. Polia ozna\u010Den\xE9 * s\xFA povinn\xE9.",
      name: "Meno",
      email: "E-mailov\xE1 adresa",
      order: "\u010C\xEDslo objedn\xE1vky",
      orderDate: "D\xE1tum objedn\xE1vky",
      items: "Vr\xE1ten\xE9 polo\u017Eky",
      itemsHint: "Nechajte pr\xE1zdne, ak chcete odst\xFApi\u0165 od celej objedn\xE1vky.",
      errorSummary: "Opravte, pros\xEDm, nasleduj\xFAce:",
      errRequired: "{field}: vypl\u0148te toto pole.",
      errEmail: "Zadajte platn\xFA e-mailov\xFA adresu.",
      sending: "Odosiela sa...",
      successHeading: "Va\u0161e odst\xFApenie sme prijali",
      successBody: "Va\u0161e odst\xFApenie sme prijali {date} o {time} a potvrdenie o prijat\xED sme poslali na {email}. Obchod ho skontroluje a ozve sa v\xE1m oh\u013Eadom \u010Fal\u0161\xEDch krokov.",
      successNoReceipt: "Va\u0161e odst\xFApenie sme prijali {date} o {time}, ale potvrdenie o prijat\xED sa nepodarilo posla\u0165 na {email}. Ulo\u017Ete si alebo vytla\u010Dte t\xFAto str\xE1nku: je to va\u0161e potvrdenie a obsahuje \xFAdaje, ktor\xE9 ste odoslali. Obchod va\u0161e odst\xFApenie skontroluje a ozve sa v\xE1m oh\u013Eadom \u010Fal\u0161\xEDch krokov.",
      reference: "Referen\u010Dn\xE9 \u010D\xEDslo",
      failure: "Va\u0161e odst\xFApenie sa nepodarilo odosla\u0165. Sk\xFAste to znova alebo kontaktujte obchod priamo.",
      pickerLooking: "H\u013Ead\xE1me polo\u017Eky va\u0161ej objedn\xE1vky...",
      pickerFound: "Polo\u017Eky va\u0161ej objedn\xE1vky s\xFA uveden\xE9 ni\u017E\u0161ie.",
      pickerNone: "Polo\u017Eky tejto objedn\xE1vky sa nepodarilo zobrazi\u0165. Op\xED\u0161te ich ni\u017E\u0161ie alebo nechajte pole pr\xE1zdne pre cel\xFA objedn\xE1vku.",
      pickerHint: "Ozna\u010Dte vracan\xE9 polo\u017Eky. Ak neozna\u010D\xEDte ni\u010D, odst\xFApite od celej objedn\xE1vky.",
      quantity: "Po\u010Det",
      pickerExcluded: "Obchod t\xFAto polo\u017Eku vyl\xFA\u010Dil z odst\xFApenia.",
      details: "\u010Eal\u0161ie inform\xE1cie",
      detailsHint: "\u010Coko\u013Evek \u010Fal\u0161ie chcete obchodu ozn\xE1mi\u0165. Odst\xFApenie nemus\xEDte zd\xF4vod\u0148ova\u0165.",
      periodNote: "Tento obchod v\xE1m d\xE1va na odst\xFApenie {days} dn\xED od prevzatia objedn\xE1vky.",
      lawNote: "Od zmluvy m\xF4\u017Eete odst\xFApi\u0165 do {days} dn\xED od prevzatia objedn\xE1vky.",
      orderOptional: "Nepovinn\xE9, ak uvediete e-mailov\xFA adresu z objedn\xE1vky.",
      exclusionNote: "Tento obchod vylu\u010Duje niektor\xE9 polo\u017Eky z odst\xFApenia: {list}. Ak si mysl\xEDte, \u017Ee sa to na va\u0161u polo\u017Eku nevz\u0165ahuje, m\xF4\u017Eete odst\xFApenie aj tak odosla\u0165 a obchod ho skontroluje.",
      privacyNote: "Pre\u010D\xEDtajte si, pros\xEDm, na\u0161e {link}.",
      privacyLink: "inform\xE1cie o ochrane osobn\xFDch \xFAdajov",
      safetyHeading: "Inform\xE1cie o bezpe\u010Dnosti v\xFDrobku",
      manufacturer: "V\xFDrobca",
      responsiblePerson: "Zodpovedn\xE1 osoba v E\xDA",
      identifiers: "Identifik\xE1cia v\xFDrobku",
      warnings: "Upozornenia a bezpe\u010Dnostn\xE9 inform\xE1cie",
      safetySummary: "Bezpe\u010Dnos\u0165 v\xFDrobku (v\xFDrobca: {name})",
      hazardHeading: "Ozna\u010Denie nebezpe\u010Dnosti",
      hazardStatements: "V\xFDstra\u017En\xE9 upozornenia",
      precautions: "Bezpe\u010Dnostn\xE9 upozornenia",
      dataInfo: "\xDAdaje, ktor\xE9 tento v\xFDrobok zhroma\u017E\u010Fuje",
      dataInfoLink: "Inform\xE1cie v\xFDrobcu o \xFAdajoch"
    },
    sl: {
      withdrawHeading: "Odstop od pogodbe",
      withdrawIntro: "S tem obrazcem odstopite od nakupa. Razloga vam ni treba navesti. Polja, ozna\u010Dena z *, so obvezna.",
      name: "Ime in priimek",
      email: "E-po\u0161tni naslov",
      order: "\u0160tevilka naro\u010Dila",
      orderDate: "Datum naro\u010Dila",
      items: "Izdelki, ki jih vra\u010Date",
      itemsHint: "Pustite prazno, \u010De odstopate od celotnega naro\u010Dila.",
      errorSummary: "Popravite naslednje:",
      errRequired: "{field}: izpolnite to polje.",
      errEmail: "Vnesite veljaven e-po\u0161tni naslov.",
      sending: "Po\u0161iljanje...",
      successHeading: "Va\u0161 odstop smo prejeli",
      successBody: "Va\u0161 odstop smo prejeli {date} ob {time} in poslali potrdilo o prejemu na {email}. Trgovina ga bo preverila in se vam oglasila glede nadaljnjih korakov.",
      successNoReceipt: "Va\u0161 odstop smo prejeli {date} ob {time}, vendar potrdila o prejemu nismo mogli poslati na {email}. To stran zdaj shranite ali natisnite: je va\u0161e potrdilo in prikazuje podatke, ki ste jih poslali. Trgovina bo va\u0161 odstop preverila in se vam oglasila glede nadaljnjih korakov.",
      reference: "Referen\u010Dna \u0161tevilka",
      failure: "Va\u0161ega odstopa ni bilo mogo\u010De poslati. Poskusite znova ali se neposredno obrnite na trgovino.",
      pickerLooking: "I\u0161\u010Demo izdelke iz va\u0161ega naro\u010Dila...",
      pickerFound: "Izdelki iz va\u0161ega naro\u010Dila so navedeni spodaj.",
      pickerNone: "Izdelkov tega naro\u010Dila ni bilo mogo\u010De prikazati. Opi\u0161ite jih spodaj ali pustite polje prazno za celotno naro\u010Dilo.",
      pickerHint: "Ozna\u010Dite izdelke, ki jih vra\u010Date. \u010Ce ne ozna\u010Dite ni\u010Desar, odstopite od celotnega naro\u010Dila.",
      quantity: "Koli\u010Dina",
      pickerExcluded: "Trgovina je ta izdelek izvzela iz pravice do odstopa.",
      details: "Dodatne informacije",
      detailsHint: "Karkoli drugega \u017Eelite sporo\u010Diti trgovini. Odstopa vam ni treba utemeljiti.",
      periodNote: "Ta trgovina vam za odstop daje {days} dni od prejema naro\u010Dila.",
      lawNote: "Odstopite lahko v {days} dneh od prejema naro\u010Dila.",
      orderOptional: "Neobvezno, \u010De uporabite e-po\u0161tni naslov iz naro\u010Dila.",
      exclusionNote: "Ta trgovina nekatere izdelke izvzame iz pravice do odstopa: {list}. \u010Ce menite, da to za va\u0161 izdelek ne velja, lahko odstop vseeno po\u0161ljete in trgovina ga bo preverila.",
      privacyNote: "Oglejte si na\u0161e {link}.",
      privacyLink: "obvestilo o zasebnosti",
      safetyHeading: "Informacije o varnosti izdelka",
      manufacturer: "Proizvajalec",
      responsiblePerson: "Odgovorna oseba v EU",
      identifiers: "Identifikacija izdelka",
      warnings: "Opozorila in varnostne informacije",
      safetySummary: "Varnost izdelka (proizvajalec: {name})",
      hazardHeading: "Ozna\u010Devanje nevarnosti",
      hazardStatements: "Stavki o nevarnosti",
      precautions: "Previdnostni stavki",
      dataInfo: "Podatki, ki jih zbira ta izdelek",
      dataInfoLink: "Informacije proizvajalca o podatkih"
    },
    sv: {
      withdrawHeading: "\xC5ngra ditt avtal",
      withdrawIntro: "Anv\xE4nd det h\xE4r formul\xE4ret f\xF6r att \xE5ngra ditt k\xF6p. Du beh\xF6ver inte ange n\xE5got sk\xE4l. F\xE4lt markerade med * \xE4r obligatoriska.",
      name: "Namn",
      email: "E-postadress",
      order: "Ordernummer",
      orderDate: "Orderdatum",
      items: "Varor som du returnerar",
      itemsHint: "L\xE4mna tomt f\xF6r att \xE5ngra hela ordern.",
      errorSummary: "R\xE4tta f\xF6ljande:",
      errRequired: "{field}: fyll i det h\xE4r f\xE4ltet.",
      errEmail: "Ange en giltig e-postadress.",
      sending: "Skickar...",
      successHeading: "Vi har tagit emot ditt fr\xE5ntr\xE4dande",
      successBody: "Vi tog emot ditt fr\xE5ntr\xE4dande den {date} kl. {time} och skickade en mottagningsbekr\xE4ftelse till {email}. Butiken g\xE5r igenom det och kontaktar dig om n\xE4sta steg.",
      successNoReceipt: "Vi tog emot ditt fr\xE5ntr\xE4dande den {date} kl. {time}, men kunde inte skicka en mottagningsbekr\xE4ftelse till {email}. Spara eller skriv ut den h\xE4r sidan nu: den \xE4r din bekr\xE4ftelse och visar uppgifterna du skickade. Butiken g\xE5r igenom ditt fr\xE5ntr\xE4dande och kontaktar dig om n\xE4sta steg.",
      reference: "Referens",
      failure: "Ditt fr\xE5ntr\xE4dande kunde inte skickas. F\xF6rs\xF6k igen eller kontakta butiken direkt f\xF6r att \xE5ngra k\xF6pet.",
      pickerLooking: "S\xF6ker efter varorna i din order...",
      pickerFound: "Varorna i din order visas nedan.",
      pickerNone: "Vi kunde inte visa varorna i den h\xE4r ordern. Beskriv dem nedan eller l\xE4mna f\xE4ltet tomt f\xF6r hela ordern.",
      pickerHint: "Markera de varor du returnerar. Markera inga f\xF6r att \xE5ngra hela ordern.",
      quantity: "Antal",
      pickerExcluded: "Undantagen fr\xE5n \xE5ngerr\xE4tten av butiken.",
      details: "Ytterligare information",
      detailsHint: "N\xE5got annat du vill ber\xE4tta f\xF6r butiken. Du beh\xF6ver inte motivera att du \xE5ngrar k\xF6pet.",
      periodNote: "Den h\xE4r butiken ger dig {days} dagar fr\xE5n att du tagit emot din order att \xE5ngra k\xF6pet.",
      lawNote: "Du kan \xE5ngra k\xF6pet inom {days} dagar fr\xE5n att du tagit emot din order.",
      orderOptional: "Valfritt om du anv\xE4nder e-postadressen fr\xE5n din order.",
      exclusionNote: "Den h\xE4r butiken undantar vissa varor fr\xE5n \xE5ngerr\xE4tten: {list}. Om du anser att det inte g\xE4ller din vara kan du \xE4nd\xE5 skicka ditt fr\xE5ntr\xE4dande, och butiken g\xE5r igenom det.",
      privacyNote: "L\xE4s v\xE5r {link}.",
      privacyLink: "integritetspolicy",
      safetyHeading: "Information om produkts\xE4kerhet",
      manufacturer: "Tillverkare",
      responsiblePerson: "Ansvarig person i EU",
      identifiers: "Produktidentifiering",
      warnings: "Varningar och s\xE4kerhetsinformation",
      safetySummary: "Produkts\xE4kerhet (tillverkare: {name})",
      hazardHeading: "Farom\xE4rkning",
      hazardStatements: "Faroangivelser",
      precautions: "Skyddsangivelser",
      dataInfo: "Data som den h\xE4r produkten samlar in",
      dataInfoLink: "Tillverkarens information om data"
    }
  };

  // src/i18n-eu.mjs
  var LANGUAGE_LABELS = withdrawal_labels_languages_default.languages;
  var TABLES = { ...TEXT, ...TEXT_EU };
  var LANGUAGES = Object.keys(TABLES);
  function pickLanguage(tag) {
    const base = String(tag || "").toLowerCase().split(/[-_]/)[0];
    return LANGUAGES.includes(base) ? base : "en";
  }
  function t(lang, key, vars = {}, given = void 0) {
    const own = given && typeof given[key] === "string" ? given[key] : void 0;
    const s = own ?? TABLES[pickLanguage(lang)]?.[key] ?? TABLES.en?.[key] ?? key;
    return s.replace(/\{(\w+)\}/g, (m, name) => name in vars ? String(vars[name]) : m);
  }
  function labelsFor2(country, pageLang = "") {
    const base = String(pageLang || "").toLowerCase().split(/[-_]/)[0];
    const own = LABELS[String(country || "").toUpperCase()];
    const directive = LANGUAGE_LABELS[base];
    if (directive && !LANGUAGE_COUNTRY[base] && (!own || own.language !== base)) {
      return {
        language: base,
        withdraw_button: capitalize(directive.withdraw_button, base),
        confirm_button: capitalize(directive.confirm_button, base),
        order_button: null,
        source: directive.source,
        confidence: directive.confidence
      };
    }
    return labelsFor(country, pageLang);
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
  function dataInfoNodes(doc, info, text2) {
    if (!info) return null;
    const nodes = [];
    if (info.text) nodes.push(String(info.text));
    if (info.url && /^https?:\/\//i.test(info.url)) {
      if (nodes.length) nodes.push(h(doc, "br"));
      nodes.push(h(doc, "a", { href: info.url }, [text2("dataInfoLink")]));
    }
    return nodes.length ? h(doc, "dd", { class: "shopproof-multiline" }, nodes) : null;
  }
  function statements(list) {
    return Array.isArray(list) ? list.filter((s) => s && s.text) : [];
  }
  function hazardNodes(doc, hazard, text2, uiLang) {
    if (!hazard || typeof hazard !== "object") return null;
    const own = typeof hazard.lang === "string" && /^[a-z]{2}$/.test(hazard.lang) && hazard.lang !== uiLang ? { lang: hazard.lang } : {};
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
        own,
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
              ...own,
              src: p.src,
              alt: String(p.alt || p.code || ""),
              width: "64",
              height: "64",
              loading: "lazy"
            })
          )
        ) : null,
        hazard.signalWord ? h(doc, "p", { class: "shopproof-signal-word" }, [
          h(doc, "strong", own, [String(hazard.signalWord)])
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
      const hazard = data ? hazardNodes(doc, data.hazard, text2, lang) : null;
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
        const info = dataInfoNodes(doc, data.dataInfo, text2);
        if (info) items.push(h(doc, "dt", {}, [text2("dataInfo")]), info);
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
      const labels = labelsFor2(this.getAttribute("country"), pageLangOf(this));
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
      return labelsFor2(this.getAttribute("country"), pageLangOf(this));
    }
    get uiLang() {
      return this.getAttribute("text-lang") || languageOf(this, this.labels.language);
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
    if (days >= 14) {
      const text2 = form.tr(days > 14 ? "periodNote" : "lawNote", { days });
      out.push(h(doc, "p", { class: "shopproof-period" }, [text2]));
    }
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
