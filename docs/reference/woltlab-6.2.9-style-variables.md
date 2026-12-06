# WoltLab Suite 6.2.9 – registrierte Stilvariablen (Referenz)

Automatisch erzeugt mit `scripts/extract-style-variables.py`. Nicht manuell bearbeiten.

- Quelle: Offizielles Release `woltlab-suite-6.2.9.zip` → `upload/WCFSetup.tar.gz` → `setup/db/install.sql` (identisch mit github.com/WoltLab/WCF, Tag `6.2.9`, Commit `a0c961b3c1613fa115f10e6560cf8e457e707b78`)
- SHA-256 der Quelldatei: `b3ee55f0c582b3b3ea0f35d2762d6cfb74a8392e95ee3f752b904088b84a8ec0`
- Anzahl Variablen: 162
- Spalte *Dark-Default*: `NULL` bedeutet, dass die Variable keinen eigenen Dunkelmodus-Wert besitzt.

Beim Stilimport übernimmt `StyleEditor::setVariables()` nur Namen, die in `wcf1_style_variable`
registriert sind; unbekannte Namen werden stillschweigend verworfen. Diese Tabelle enthält nur die
vom Core registrierten Variablen. Installierte Anwendungen (z. B. WoltLab Suite Forum) können weitere
Variablen registrieren; diese sind hier nicht enthalten und müssen an einer Testinstallation ermittelt werden.

| # | Variable | Default (hell) | Dark-Default |
|---:|---|---|---|
| 1 | `individualScss` | *(leer)* | NULL |
| 2 | `messageSidebarOrientation` | `left` | NULL |
| 3 | `overrideScss` | *(leer)* | NULL |
| 4 | `pageLogo` | *(leer)* | NULL |
| 5 | `pageLogoWidth` | `281` | NULL |
| 6 | `pageLogoHeight` | `40` | NULL |
| 7 | `pageLogoMobile` | *(leer)* | NULL |
| 8 | `useFluidLayout` | `1` | NULL |
| 9 | `wcfButtonBackground` | `rgba(207, 216, 220, 1)` | `rgba(47, 57, 76, 1)` |
| 10 | `wcfButtonBackgroundActive` | `rgba(120, 144, 156, 1)` | `rgba(37, 45, 60, 1)` |
| 11 | `wcfButtonDisabledBackground` | `rgba(223, 223, 223, 1)` | `rgba(38, 39, 42, 1)` |
| 12 | `wcfButtonDisabledText` | `rgba(165, 165, 165, 1)` | `rgba(112, 115, 118, 1)` |
| 13 | `wcfButtonPrimaryBackground` | `rgba(29, 122, 197, 1)` | `rgba(1, 87, 155, 1)` |
| 14 | `wcfButtonPrimaryBackgroundActive` | `rgba(26, 107, 173, 1)` | `rgba(1, 75, 132, 1)` |
| 15 | `wcfButtonPrimaryText` | `rgba(255, 255, 255, 1)` | `rgba(231, 236, 245, 1)` |
| 16 | `wcfButtonPrimaryTextActive` | `rgba(255, 255, 255, 1)` | `rgba(231, 236, 245, 1)` |
| 17 | `wcfButtonText` | `rgba(33, 33, 33, 1)` | `rgba(230, 231, 234, 1)` |
| 18 | `wcfButtonTextActive` | `rgba(255, 255, 255, 1)` | `rgba(230, 231, 234, 1)` |
| 19 | `wcfContentBackground` | `rgba(250, 250, 250, 1)` | `rgba(26, 29, 33, 1)` |
| 20 | `wcfContentBorder` | `rgba(65, 121, 173, 1)` | `rgba(98, 113, 136, 1)` |
| 21 | `wcfContentBorderInner` | `rgba(224, 224, 224, 1)` | `rgba(54, 55, 59, 1)` |
| 22 | `wcfContentContainerBackground` | `rgba(255, 255, 255, 1)` | `rgba(34, 37, 41, 1)` |
| 23 | `wcfContentContainerBorder` | `rgba(236, 241, 247, 1)` | `rgba(54, 55, 59, 1)` |
| 24 | `wcfContentDimmedLink` | `rgba(52, 73, 94, 1)` | `rgba(29, 155, 209, 1)` |
| 25 | `wcfContentDimmedLinkActive` | `rgba(52, 73, 94, 1)` | `rgba(64, 179, 228, 1)` |
| 26 | `wcfContentDimmedText` | `rgba(113, 117, 122, 1)` | `rgba(138, 140, 143, 1)` |
| 27 | `wcfContentHeadlineBorder` | `rgba(238, 238, 238, 1)` | `rgba(54, 55, 59, 1)` |
| 28 | `wcfContentHeadlineLink` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 29 | `wcfContentHeadlineLinkActive` | `rgba(58, 58, 61, 1)` | `rgba(158, 158, 158, 1)` |
| 30 | `wcfContentHeadlineText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 31 | `wcfContentLink` | `rgba(38, 113, 166, 1)` | `rgba(29, 155, 209, 1)` |
| 32 | `wcfContentLinkActive` | `rgba(22, 81, 124, 1)` | `rgba(64, 179, 228, 1)` |
| 33 | `wcfContentText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 34 | `wcfDropdownBackground` | `rgba(255, 255, 255, 1)` | `rgba(34, 37, 41, 1)` |
| 35 | `wcfDropdownBackgroundActive` | `rgba(238, 238, 238, 1)` | `rgba(44, 49, 59, 1)` |
| 36 | `wcfDropdownBorderInner` | `rgba(238, 238, 238, 1)` | `rgba(54, 55, 59, 1)` |
| 37 | `wcfDropdownLink` | `rgba(33, 33, 33, 1)` | `rgba(209, 210, 211, 1)` |
| 38 | `wcfDropdownLinkActive` | `rgba(33, 33, 33, 1)` | `rgba(239, 239, 239, 1)` |
| 39 | `wcfDropdownText` | `rgba(33, 33, 33, 1)` | `rgba(209, 210, 211, 1)` |
| 40 | `wcfEditorButtonBackground` | `rgba(58, 109, 156, 1)` | `rgba(47, 57, 76, 1)` |
| 41 | `wcfEditorButtonBackgroundActive` | `rgba(36, 66, 95, 1)` | `rgba(37, 45, 60, 1)` |
| 42 | `wcfEditorButtonText` | `rgba(255, 255, 255, 1)` | `rgba(230, 231, 234, 1)` |
| 43 | `wcfEditorButtonTextActive` | `rgba(255, 255, 255, 1)` | `rgba(230, 231, 234, 1)` |
| 44 | `wcfEditorButtonTextDisabled` | `rgba(165, 165, 165, 1)` | `rgba(118, 125, 137, 1)` |
| 45 | `wcfEditorTableBorder` | `rgba(221, 221, 221, 1)` | `rgba(221, 221, 221, 1)` |
| 46 | `wcfFontFamilyFallback` | `system` | NULL |
| 47 | `wcfFontFamilyGoogle` | *(leer)* | NULL |
| 48 | `wcfFontLineHeight` | `1.48` | NULL |
| 49 | `wcfFontSizeDefault` | `15px` | NULL |
| 50 | `wcfFontSizeHeadline` | `18px` | NULL |
| 51 | `wcfFontSizeSection` | `23px` | NULL |
| 52 | `wcfFontSizeSmall` | `12px` | NULL |
| 53 | `wcfFontSizeTitle` | `28px` | NULL |
| 54 | `wcfFooterBackground` | `rgba(58, 109, 156, 1)` | `rgba(30, 39, 52, 1)` |
| 55 | `wcfFooterBoxBackground` | `rgba(236, 239, 241, 1)` | `rgba(26, 34, 45, 1)` |
| 56 | `wcfFooterBoxHeadlineLink` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 57 | `wcfFooterBoxHeadlineLinkActive` | `rgba(58, 58, 61, 1)` | `rgba(255, 255, 255, 1)` |
| 58 | `wcfFooterBoxHeadlineText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 59 | `wcfFooterBoxLink` | `rgba(38, 113, 166, 1)` | `rgba(29, 155, 209, 1)` |
| 60 | `wcfFooterBoxLinkActive` | `rgba(22, 81, 124, 1)` | `rgba(64, 179, 228, 1)` |
| 61 | `wcfFooterBoxText` | `rgba(58, 58, 61, 1)` | `rgba(158, 158, 158, 1)` |
| 62 | `wcfFooterCopyrightBackground` | `rgba(50, 92, 132, 1)` | `rgba(36, 46, 61, 1)` |
| 63 | `wcfFooterCopyrightLink` | `rgba(217, 220, 222, 1)` | `rgba(182, 184, 185, 1)` |
| 64 | `wcfFooterCopyrightLinkActive` | `rgba(255, 255, 255, 1)` | `rgba(217, 220, 222, 1)` |
| 65 | `wcfFooterCopyrightText` | `rgba(217, 220, 222, 1)` | `rgba(182, 184, 185, 1)` |
| 66 | `wcfFooterHeadlineLink` | `rgba(255, 255, 255, 1)` | `rgba(209, 210, 211, 1)` |
| 67 | `wcfFooterHeadlineLinkActive` | `rgba(255, 255, 255, 1)` | `rgba(255, 255, 255, 1)` |
| 68 | `wcfFooterHeadlineText` | `rgba(233, 235, 236, 1)` | `rgba(209, 210, 211, 1)` |
| 69 | `wcfFooterLink` | `rgba(255, 255, 255, 1)` | `rgba(30, 163, 220, 1)` |
| 70 | `wcfFooterLinkActive` | `rgba(255, 255, 255, 1)` | `rgba(75, 184, 231, 1)` |
| 71 | `wcfFooterText` | `rgba(217, 220, 222, 1)` | `rgba(158, 158, 158, 1)` |
| 72 | `wcfHeaderBackground` | `rgba(58, 109, 156, 1)` | `rgba(30, 39, 52, 1)` |
| 73 | `wcfHeaderText` | `rgba(255, 255, 255, 1)` | `rgba(209, 210, 211, 1)` |
| 74 | `wcfHeaderLink` | `rgba(255, 255, 255, 1)` | `rgba(209, 210, 211, 1)` |
| 75 | `wcfHeaderLinkActive` | `rgba(255, 255, 255, 1)` | `rgba(255, 255, 255, 1)` |
| 76 | `wcfHeaderMenuBackground` | `rgba(50, 92, 132, 1)` | `rgba(36, 46, 61, 1)` |
| 77 | `wcfHeaderMenuLinkBackground` | `rgba(43, 79, 113, 1)` | `rgba(36, 46, 61, 1)` |
| 78 | `wcfHeaderMenuLinkBackgroundActive` | `rgba(36, 66, 95, 1)` | `rgba(43, 56, 74, 1)` |
| 79 | `wcfHeaderMenuLink` | `rgba(255, 255, 255, 1)` | `rgba(183, 186, 191, 1)` |
| 80 | `wcfHeaderMenuLinkActive` | `rgba(255, 255, 255, 1)` | `rgba(224, 227, 230, 1)` |
| 81 | `wcfHeaderMenuDropdownBackground` | `rgba(36, 66, 95, 1)` | `rgba(43, 56, 74, 1)` |
| 82 | `wcfHeaderMenuDropdownBackgroundActive` | `rgba(65, 121, 173, 1)` | `rgba(38, 49, 64, 1)` |
| 83 | `wcfHeaderMenuDropdownLink` | `rgba(255, 255, 255, 1)` | `rgba(224, 227, 230, 1)` |
| 84 | `wcfHeaderMenuDropdownLinkActive` | `rgba(255, 255, 255, 1)` | `rgba(229, 231, 234, 1)` |
| 85 | `wcfHeaderSearchBoxBackground` | `rgba(50, 92, 132, 1)` | `rgba(36, 46, 61, 1)` |
| 86 | `wcfHeaderSearchBoxBackgroundActive` | `rgba(50, 92, 132, 1)` | `rgba(43, 56, 74, 1)` |
| 87 | `wcfHeaderSearchBoxText` | `rgba(255, 255, 255, 1)` | `rgba(255, 255, 255, 1)` |
| 88 | `wcfHeaderSearchBoxTextActive` | `rgba(255, 255, 255, 1)` | `rgba(255, 255, 255, 1)` |
| 89 | `wcfHeaderSearchBoxPlaceholder` | `rgba(207, 207, 207, 1)` | `rgba(207, 207, 207, 1)` |
| 90 | `wcfHeaderSearchBoxPlaceholderActive` | `rgba(207, 207, 207, 1)` | `rgba(207, 207, 207, 1)` |
| 91 | `wcfInputBackground` | `rgba(241, 246, 251, 1)` | `rgba(26, 29, 33, 1)` |
| 92 | `wcfInputBackgroundActive` | `rgba(241, 246, 251, 1)` | `rgba(26, 29, 33, 1)` |
| 93 | `wcfInputBorder` | `rgba(176, 200, 224, 1)` | `rgba(87, 88, 86, 1)` |
| 94 | `wcfInputBorderActive` | `rgba(41, 128, 185, 1)` | `rgba(173, 174, 175, 1)` |
| 95 | `wcfInputDisabledBackground` | `rgba(245, 245, 245, 1)` | `rgba(34, 37, 41, 1)` |
| 96 | `wcfInputDisabledBorder` | `rgba(174, 176, 179, 1)` | `rgba(56, 56, 57, 1)` |
| 97 | `wcfInputDisabledText` | `rgba(125, 130, 100, 1)` | `rgba(118, 119, 121, 1)` |
| 98 | `wcfInputLabel` | `rgba(59, 109, 169, 1)` | `rgba(144, 164, 174, 1)` |
| 99 | `wcfInputText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 100 | `wcfInputTextActive` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 101 | `wcfInputPlaceholder` | `rgba(169, 169, 169, 1)` | `rgba(122, 123, 125, 1)` |
| 102 | `wcfInputPlaceholderActive` | `rgba(204, 204, 204, 1)` | `rgba(122, 123, 125, 1)` |
| 103 | `wcfLayoutFixedWidth` | `1200px` | NULL |
| 104 | `wcfLayoutMaxWidth` | `1400px` | NULL |
| 105 | `wcfLayoutMinWidth` | `1000px` | NULL |
| 106 | `wcfNavigationBackground` | `rgba(236, 239, 241, 1)` | `rgba(26, 34, 45, 1)` |
| 107 | `wcfNavigationLink` | `rgba(58, 58, 61, 1)` | `rgba(179, 182, 185, 1)` |
| 108 | `wcfNavigationLinkActive` | `rgba(58, 58, 61, 1)` | `rgba(205, 207, 208, 1)` |
| 109 | `wcfNavigationText` | `rgba(170, 170, 170, 1)` | `rgba(179, 182, 185, 1)` |
| 110 | `wcfPageThemeColor` | *(leer)* | NULL |
| 111 | `wcfSidebarBackground` | `rgba(236, 241, 247, 1)` | `rgba(30, 39, 52, 1)` |
| 112 | `wcfSidebarDimmedLink` | `rgba(58, 58, 61, 1)` | `rgba(29, 155, 209, 1)` |
| 113 | `wcfSidebarDimmedLinkActive` | `rgba(58, 58, 61, 1)` | `rgba(64, 179, 228, 1)` |
| 114 | `wcfSidebarDimmedText` | `rgba(105, 109, 114, 1)` | `rgba(139, 141, 145, 1)` |
| 115 | `wcfSidebarHeadlineLink` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 116 | `wcfSidebarHeadlineLinkActive` | `rgba(58, 58, 61, 1)` | `rgba(158, 158, 158, 1)` |
| 117 | `wcfSidebarHeadlineText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 118 | `wcfSidebarLink` | `rgba(38, 113, 166, 1)` | `rgba(29, 155, 209, 1)` |
| 119 | `wcfSidebarLinkActive` | `rgba(22, 81, 124, 1)` | `rgba(64, 179, 228, 1)` |
| 120 | `wcfSidebarText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 121 | `wcfStatusErrorBackground` | `rgba(242, 222, 222, 1)` | `rgba(116, 38, 30, 1)` |
| 122 | `wcfStatusErrorBorder` | `rgba(235, 204, 204, 1)` | `rgba(139, 46, 36, 1)` |
| 123 | `wcfStatusErrorLink` | `rgba(132, 53, 52, 1)` | `rgba(201, 170, 165, 1)` |
| 124 | `wcfStatusErrorLinkActive` | `rgba(132, 53, 52, 1)` | `rgba(201, 170, 165, 1)` |
| 125 | `wcfStatusErrorText` | `rgba(169, 68, 66, 1)` | `rgba(201, 170, 165, 1)` |
| 126 | `wcfStatusInfoBackground` | `rgba(217, 237, 247, 1)` | `rgba(12, 81, 92, 1)` |
| 127 | `wcfStatusInfoBorder` | `rgba(188, 223, 241, 1)` | `rgba(14, 97, 110, 1)` |
| 128 | `wcfStatusInfoLink` | `rgba(36, 82, 105, 1)` | `rgba(171, 191, 196, 1)` |
| 129 | `wcfStatusInfoLinkActive` | `rgba(36, 82, 105, 1)` | `rgba(171, 191, 196, 1)` |
| 130 | `wcfStatusInfoText` | `rgba(49, 112, 143, 1)` | `rgba(171, 191, 196, 1)` |
| 131 | `wcfStatusSuccessBackground` | `rgba(223, 240, 216, 1)` | `rgba(0, 94, 70, 1)` |
| 132 | `wcfStatusSuccessBorder` | `rgba(208, 233, 198, 1)` | `rgba(0, 113, 84, 1)` |
| 133 | `wcfStatusSuccessLink` | `rgba(43, 84, 44, 1)` | `rgba(180, 203, 195, 1)` |
| 134 | `wcfStatusSuccessLinkActive` | `rgba(43, 84, 44, 1)` | `rgba(180, 203, 195, 1)` |
| 135 | `wcfStatusSuccessText` | `rgba(60, 118, 61, 1)` | `rgba(180, 203, 195, 1)` |
| 136 | `wcfStatusWarningBackground` | `rgba(252, 248, 227, 1)` | `rgba(122, 78, 9, 1)` |
| 137 | `wcfStatusWarningBorder` | `rgba(250, 242, 204, 1)` | `rgba(146, 94, 11, 1)` |
| 138 | `wcfStatusWarningLink` | `rgba(102, 81, 44, 1)` | `rgba(221, 209, 194, 1)` |
| 139 | `wcfStatusWarningLinkActive` | `rgba(102, 81, 44, 1)` | `rgba(221, 209, 194, 1)` |
| 140 | `wcfStatusWarningText` | `rgba(138, 109, 59, 1)` | `rgba(221, 209, 194, 1)` |
| 141 | `wcfTabularBoxBackgroundActive` | `rgba(242, 242, 242, 1)` | `rgba(30, 33, 36, 1)` |
| 142 | `wcfTabularBoxBorderInner` | `rgba(238, 238, 238, 1)` | `rgba(54, 55, 59, 1)` |
| 143 | `wcfTabularBoxHeadline` | `rgba(38, 113, 166, 1)` | `rgba(29, 155, 209, 1)` |
| 144 | `wcfTabularBoxHeadlineActive` | `rgba(22, 81, 124, 1)` | `rgba(64, 179, 228, 1)` |
| 145 | `wcfTextShadowDark` | `rgba(0, 0, 0, .8)` | `rgba(0, 0, 0, .8)` |
| 146 | `wcfTextShadowLight` | `rgba(255, 255, 255, .8)` | `rgba(255, 255, 255, .8)` |
| 147 | `wcfTooltipBackground` | `rgba(0, 0, 0, .8)` | `rgba(0, 0, 0, .8)` |
| 148 | `wcfTooltipText` | `rgba(255, 255, 255, 1)` | `rgba(255, 255, 255, 1)` |
| 149 | `wcfUserMenuBackground` | `rgba(255, 255, 255, 1)` | `rgba(34, 37, 41, 1)` |
| 150 | `wcfUserMenuBackgroundActive` | `rgba(239, 239, 239, 1)` | `rgba(44, 49, 59, 1)` |
| 151 | `wcfUserMenuText` | `rgba(58, 58, 61, 1)` | `rgba(209, 210, 211, 1)` |
| 152 | `wcfUserMenuTextActive` | `rgba(58, 58, 61, 1)` | `rgba(239, 239, 239, 1)` |
| 153 | `wcfUserMenuTextDimmed` | `rgba(108, 108, 108, 1)` | `rgba(149, 152, 156, 1)` |
| 154 | `wcfUserMenuIndicator` | `rgba(49, 138, 220, 1)` | `rgba(49, 138, 220, 1)` |
| 155 | `wcfUserMenuBorder` | `rgba(221, 221, 221, 1)` | `rgba(54, 55, 59, 1)` |
| 156 | `wcfSidebarBorder` | `rgba(236, 241, 247, 0)` | `rgba(57, 65, 77, 1)` |
| 157 | `individualScssDarkMode` | *(leer)* | *(leer)* |
| 158 | `wcfHeaderMenuDropdownBorder` | `rgba(36, 66, 95, 1)` | `rgba(36, 66, 95, 1)` |
| 159 | `wcfToggleButtonBackground` | `rgba(105, 109, 114, 1)` | `rgba(89, 89, 89, 1)` |
| 160 | `wcfToggleButtonBackgroundActive` | `rgba(60, 118, 61, 1)` | `rgba(0, 113, 84, 1)` |
| 161 | `wcfToggleButtonSliderBackground` | `rgba(250, 250, 250, 1)` | `rgba(203, 203, 203, 1)` |
| 162 | `wcfToggleButtonSliderBackgroundActive` | `rgba(250, 250, 250, 1)` | `rgba(203, 203, 203, 1)` |
