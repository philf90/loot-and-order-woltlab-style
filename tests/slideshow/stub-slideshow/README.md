# Test-Stub für „Teaser Slideshow Pro“ (nur lokale Tests)

**Nicht das Plugin und nie ausliefern.** Das Original (`de.darkwood-studios.wcf.slideshow`, Darkwood.Design) ist kommerziell und
gehört nicht ins Repository. Der Stub trägt dieselbe Paketkennung und bringt ein eigenes Template `boxTeaserSlideshow` mit, das
dieselben Variablen und Slide-Eigenschaften liest wie das Original 6.2.2 (auf der Testinstanz am 2026-12-27 im ACP nachgelesen)
und sie an denselben Stellen maskiert oder unmaskiert ausgibt. Skript, Stylesheet und Verwaltung fehlen.

Was der Stub nicht zeigt: ob eine neuere Version des Plugins andere Variablen verlangt. Vor einem Plugin-Update auf der Testinstanz
prüfen (`docs/slideshow-package.md`).

Bauen: `bash tests/slideshow/build-stub-slideshow.sh` → `build/stub-slideshow/de.darkwood-studios.wcf.slideshow_stub.tar.gz`.
