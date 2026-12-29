{* Knopf „Gegenstand einfügen“ im Editor (ab 0.32.0): öffnet die Suche statt der Marken des Kürzels. Template-Listener in
   shared_wysiwyg, im Frontend und im ACP (das nur Vorlagen mit `shared_` aus templates/ lädt).
   `__literal`: Variablen setzt erst das Skript ein. *}
<script data-relocate="true">
	require(["WoltLabSuite/Core/Component/Ckeditor", "WoltLabSuite/Core/Component/Ckeditor/Event"], ({ getCkeditor }, { listenToCkeditor }) => {
		{jsphrase name='wcf.lootandorder.item.insert'}
		{jsphrase name='wcf.lootandorder.item.search'}
		{jsphrase name='wcf.lootandorder.item.search.description'}
		{jsphrase name='wcf.lootandorder.item.search.empty'}
		{jsphrase name='wcf.lootandorder.item.search.error'}
		WoltLabLanguage.registerPhrase('wcf.lootandorder.item.search.more', '{jslang __literal=true}wcf.lootandorder.item.search.more{/jslang}');
		{jsphrase name='wcf.lootandorder.item.search.notReady'}
		WoltLabLanguage.registerPhrase('wcf.lootandorder.item.search.results', '{jslang __literal=true}wcf.lootandorder.item.search.results{/jslang}');
		WoltLabLanguage.registerPhrase('wcf.lootandorder.item.number', '{jslang __literal=true}wcf.lootandorder.item.number{/jslang}');

		const element = document.getElementById('{unsafe:$wysiwygSelector|encodeJS}');
		if (element === null) {
			return;
		}
		listenToCkeditor(element).bbcode(({ bbcode }) => {
			if (bbcode !== "item") {
				return false;
			}
			require(["lootandorder/itemPicker"], ({ open }) => open(getCkeditor(element)));

			return true;
		});
	});
</script>
