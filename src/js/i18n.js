/* globals Translator */
const translator = new Translator({
    persist: false,
    defaultLanguage: 'en',
    detectLanguage: false,
    registerGlobally: 'i18n',
    filesLocation: config.ui.folders_lang,
    debug: config.dev.loglevel > 0
});

if (config.ui.language !== 'en') {
    translator
        .fetch('en')
        .then(() => translator.fetch(config.ui.language))
        .then(() => {
            translator.translatePageTo(config.ui.language);
        });
} else {
    translator.fetch('en').then(() => {
        translator.translatePageTo();
    });
}
