# Fonts

The theme serves its own fonts, so no page of it asks Google for them.
`asset/sass/base/_fonts.scss` declares them.

| File | Font | Licence |
|---|---|---|
| `inter-{latin,latin-ext,greek}-wght-normal.woff2` | Inter, variable weight. Unmodified files of `@fontsource-variable/inter` 5.3.2 | SIL OFL 1.1 (`LICENSE-inter.txt`) |
| `material-symbols-outlined.woff2` | Material Symbols Outlined 2.989, modified: one outlined, regular-weight style | Apache 2.0 (`LICENSE-material-symbols.txt`) |

The icon font keeps every icon: page blocks and modules use some that the theme
does not. Its four axes are fixed, which takes it from 4.0 MB to 0.4 MB:
`font-variation-settings` has no effect, so an icon cannot be filled or bolder.

To rebuild it (`pip install fonttools brotli`), from
`@fontsource-variable/material-symbols-outlined` 5.3.13:

```sh
fonttools varLib.instancer material-symbols-outlined-latin-full-normal.woff2 FILL=0 wght=400 GRAD=0 opsz=24 -o icons.ttf
fonttools ttLib.woff2 compress -o material-symbols-outlined.woff2 icons.ttf
```
