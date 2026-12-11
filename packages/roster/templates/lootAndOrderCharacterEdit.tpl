{* Spezialisierung und Rolle eines eigenen Charakters (ab Roster 0.9.0); Daten: LootAndOrderCharacterEditForm.
   Das Skript sperrt Rollen, die nicht zur gewählten Spezialisierung passen, und setzt eine eindeutige Rolle; die
   Prüfung macht der Server (GameData::normalize()), auch ohne JavaScript. *}
{capture assign='pageTitle'}{$character->getTitle()} – {lang}wcf.lootandorder.character.edit{/lang}{/capture}

{capture assign='contentTitle'}{lang}wcf.lootandorder.character.edit{/lang}{/capture}

{include file='userMenuSidebar'}

{include file='header' __disableAds=true __sidebarLeftHasMenu=true}

<section class="section lootAndOrderCharacterEdit__character">
	<h2 class="sectionTitle"><a href="{$character->getLink()}">{$character->getTitle()}</a></h2>
	<ul class="inlineList lootAndOrderCharacterEdit__facts">
		<li>{lang level=$character->level}wcf.lootandorder.armory.level{/lang}</li>
		<li class="lootAndOrderGameIconText">{include file='__lootAndOrderGameIcons' gameIconUrl=$raceIconUrl gameIconTitle=$character->getRaceName()}{$character->getRaceName()}</li>
		<li class="lootAndOrderGameIconText">{include file='__lootAndOrderGameIcons' gameIconUrl=$classIconUrl gameIconTitle=$character->getClassName()}{$character->getClassName()}</li>
	</ul>
</section>

<div id="lootAndOrderCharacterEdit" data-role-map="{$roleMapJson}" data-class-roles="{$classRolesJson}">
	{unsafe:$form->getHtml()}
</div>

<script data-relocate="true">
	(() => {
		const container = document.getElementById("lootAndOrderCharacterEdit");
		const select = document.getElementById("specializationID");
		if (container === null || select === null) {
			return;
		}
		const roleMap = JSON.parse(container.dataset.roleMap);
		const classRoles = JSON.parse(container.dataset.classRoles);
		const radios = Array.from(container.querySelectorAll('input[type="radio"][name="role"]'));
		const update = (choose) => {
			const allowed = select.value === "" ? classRoles : (roleMap[select.value] || []);
			for (const radio of radios) {
				if (radio.value === "") {
					continue;
				}
				const ok = allowed.includes(radio.value);
				radio.disabled = !ok;
				radio.closest("label")?.classList.toggle("lootAndOrderRoleOption--disabled", !ok);
				if (!ok && radio.checked) {
					radio.checked = false;
				}
			}
			if (choose && select.value !== "" && allowed.length === 1) {
				radios.forEach((radio) => (radio.checked = radio.value === allowed[0]));
			}
			if (!radios.some((radio) => radio.checked)) {
				const none = radios.find((radio) => radio.value === "");
				if (none) {
					none.checked = true;
				}
			}
		};
		select.addEventListener("change", () => update(true));
		update(!radios.some((radio) => radio.checked && radio.value !== ""));
	})();
</script>

{include file='footer'}
