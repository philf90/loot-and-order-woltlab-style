{capture assign='pageTitle'}{$__wcf->getActivePage()->getTitle()}{if $gridView->getPageNo() > 1} - {lang pageNo=$gridView->getPageNo()}wcf.page.pageNo{/lang}{/if}{/capture}

{capture assign='contentDescription'}{if $recipeProgress[total]}{lang loaded=$recipeProgress[loaded] total=$recipeProgress[total]}wcf.lootandorder.recipes.progress{/lang}{/if}{/capture}

{include file='header'}

<div class="section">
	<p class="lootAndOrderRoster__hint">{lang}wcf.lootandorder.recipes.description{/lang}</p>
	{if !$recipeProgress[total]}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.recipes.noData{/lang}</woltlab-core-notice>
	{else}
		{unsafe:$gridView->render()}
	{/if}
</div>

{* ab 0.18.0: Tooltip des hergestellten Gegenstands wie in der Armory (__lootAndOrderArmoryPanels): Maus neben dem
   Symbol, Tippen, Klicken und Tastatur als Dialog. Über Ereignisse am Dokument statt an den Schaltflächen, weil der Core
   die Zeilen beim Sortieren, Filtern und Blättern nachlädt und ersetzt. *}
<script data-relocate="true">
	require(["WoltLabSuite/Core/Component/Dialog", "WoltLabSuite/Core/Ui/Alignment"], ({ dialogFactory }, UiAlignment) => {
		const selector = "[data-recipe-tooltip]";
		let popover = null;
		let current = null;
		const hide = () => {
			current = null;
			if (popover !== null) {
				popover.hidden = true;
			}
		};
		const templateOf = (button) => {
			const template = button.nextElementSibling;
			return template instanceof HTMLTemplateElement ? template : null;
		};

		document.addEventListener("pointerover", (event) => {
			if (event.pointerType !== "mouse" || !(event.target instanceof Element)) {
				return;
			}
			const button = event.target.closest(selector);
			if (button === null || button === current) {
				return;
			}
			const template = templateOf(button);
			if (template === null) {
				return;
			}
			if (popover === null) {
				popover = document.createElement("div");
				popover.className = "lootAndOrderArmoryTooltip__popover";
				popover.setAttribute("aria-hidden", "true");
				document.body.append(popover);
			}
			current = button;
			popover.replaceChildren(template.content.cloneNode(true));
			popover.hidden = false;
			UiAlignment.set(popover, button, {
				horizontal: "left",
				vertical: "bottom",
				verticalOffset: 4,
			});
		});
		document.addEventListener("pointerout", (event) => {
			if (current === null || !(event.target instanceof Element) || event.target.closest(selector) !== current) {
				return;
			}
			if (event.relatedTarget instanceof Node && current.contains(event.relatedTarget)) {
				return;
			}
			hide();
		});
		document.addEventListener("click", (event) => {
			if (!(event.target instanceof Element)) {
				return;
			}
			const button = event.target.closest(selector);
			const template = button !== null ? templateOf(button) : null;
			if (template === null) {
				return;
			}
			hide();
			dialogFactory().fromElement(template).withoutControls().show(button.dataset.recipeTooltip || "");
		});
		window.addEventListener("scroll", hide, { passive: true });
	});
</script>

{include file='footer'}
