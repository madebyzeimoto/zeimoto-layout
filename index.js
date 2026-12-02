// ==========================================================
// Plugins :: zeimoto :: Layout :: Panel
// ==========================================================
//
// Adds separators to Kirby's native layout picker and editor.
//
// ==========================================================

const separatorChoice = ["separator"]
// Row attrs use the lowercase keys Kirby stores. Camel-case reads remain
// for rows created by v0.3.1 and earlier.
const rowFields = ["rowtype", "separatorsize"]

const LayoutSelector = {
  extends: "k-layout-selector",
  computed: {
    separatorChoice() {
      return separatorChoice
    },
  },
  template: `
    <k-dialog v-bind="$props" class="k-layout-selector" :size="selector?.size ?? 'medium'" @cancel="$emit('cancel')" @submit="$emit('submit', value)">
      <h3 class="k-label">{{ label }}</h3>
      <k-navigate class="k-layout-selector-options" axis="x" :style="{ '--columns': Number(selector?.columns ?? 3) }">
        <button v-for="(layout, index) in layouts" :key="index" class="k-layout-selector-option"
          :aria-current="value === layout" :aria-label="layout.join(',')" :value="layout" @click="$emit('input', layout)">
          <k-grid aria-hidden="">
            <k-column v-for="(width, column) in layout" :key="column" :width="width" />
          </k-grid>
        </button>
        <button class="k-layout-selector-option zeimoto-layout-separator-option"
          :aria-current="value?.[0] === 'separator'" :aria-label="$t('zeimoto-layout.separator')"
          :value="separatorChoice" @click="$emit('input', separatorChoice)">
          <k-grid aria-hidden="">
            <k-column class="zeimoto-layout-separator-preview" width="1/1">{{ $t("zeimoto-layout.separator") }}</k-column>
          </k-grid>
        </button>
      </k-navigate>
    </k-dialog>
  `,
}

const Separator = {
  extends: "k-layout",
  computed: {
    options() {
      return [
        { click: () => this.$emit("prepend"), icon: "angle-up", text: this.$t("insert.before") },
        { click: () => this.$emit("append"), icon: "angle-down", text: this.$t("insert.after") },
        "-",
        { click: () => this.openSettings(), icon: "settings", text: this.$t("settings") },
        { click: () => this.$emit("duplicate"), icon: "copy", text: this.$t("duplicate") },
        "-",
        { click: () => this.remove(), icon: "trash", text: this.$t("field.layout.delete") },
      ]
    },
  },
  methods: {
    openSettings() {
      this.$panel.drawer.open({
        component: "k-form-drawer",
        props: {
          icon: "settings",
          tabs: this.tabs,
          title: this.$t("settings"),
          value: {
            ...this.attrs,
            separatorsize: this.attrs?.separatorsize ?? this.attrs?.separatorSize ?? "base",
          },
        },
        on: { input: (attrs) => this.$emit("updateAttrs", attrs) },
      })
    },
  },
  template: `
    <section class="k-layout zeimoto-layout-separator" :data-disabled="disabled" :data-selected="isSelected" tabindex="0" @click="$emit('select')">
      <k-grid class="k-layout-columns">
        <k-column class="k-layout-column zeimoto-layout-separator-content" width="1/1">
          <span class="zeimoto-layout-separator-label"><strong>{{ $t('zeimoto-layout.separator') }}:</strong> {{ $t('zeimoto-layout.sizes.' + (attrs?.separatorsize ?? attrs?.separatorSize ?? 'base')) }}</span>
        </k-column>
      </k-grid>
      <nav v-if="!disabled" class="k-layout-toolbar">
        <k-sort-handle />
        <k-button class="k-layout-toolbar-button" icon="settings" :title="$t('settings')" @click="openSettings" />
        <k-button class="k-layout-toolbar-button" icon="angle-down" @click="$refs.options.toggle()" />
        <k-dropdown ref="options" :options="options" align-x="end" />
      </nav>
    </section>
  `,
}

const fieldProps = {
  reservedAnchors: { type: Array, default: () => [] },
  separatorSizes: { type: Array, default: () => [] },
}

const Layouts = {
  extends: "k-layouts",
  props: fieldProps,
  mounted() {
    document.addEventListener("pointerdown", this.deselectOutside, true)
  },
  unmounted() {
    document.removeEventListener("pointerdown", this.deselectOutside, true)
  },
  computed: {
    contentSettings() {
      if (!this.settings) return null
      // Copy without serializing: Kirby's trusted help HTML would become an
      // escaped string. Kirby also lowercases field names.
      const tabs = Object.fromEntries(
        Object.entries(this.settings.tabs ?? {}).map(([name, tab]) => [
          name,
          {
            ...tab,
            fields: Object.fromEntries(
              Object.entries(tab.fields ?? {}).filter(([field]) => !rowFields.includes(field.toLowerCase()))
            ),
          },
        ])
      )
      return { ...this.settings, tabs }
    },
    duplicateAnchors() {
      const counts = {}
      for (const row of this.rows) {
        const anchor = this.isSeparator(row) ? "" : String(row.attrs?.anchor ?? "").trim()
        if (anchor) counts[anchor] = (counts[anchor] ?? 0) + 1
      }
      return Object.keys(counts).filter((anchor) => counts[anchor] > 1)
    },
    reservedAnchorsInUse() {
      const anchors = this.rows.map((row) => (this.isSeparator(row) ? "" : String(row.attrs?.anchor ?? "").trim()))
      return this.reservedAnchors.filter((anchor) => anchors.includes(anchor))
    },
    separatorSettings() {
      return {
        tabs: {
          separator: {
            label: this.$t("zeimoto-layout.separator"),
            fields: {
              separatorsize: {
                label: this.$t("zeimoto-layout.size"),
                options: this.separatorSizes.map((size) => ({
                  text: this.$t("zeimoto-layout.sizes." + size),
                  value: size,
                })),
                type: "select",
              },
            },
          },
        },
      }
    },
  },
  methods: {
    hitLayoutSurface(target) {
      if (!(target instanceof Element)) return false
      const layout = target.closest(".k-layout")
      const surface = target.closest(".k-layout-column, .k-layout-toolbar")
      return !!layout && !!surface && this.$el.contains(layout) && layout.contains(surface)
    },
    deselectOutside(event) {
      if (!this.hitLayoutSurface(event.target)) this.selected = null
    },
    guardLayoutClick(event) {
      const layout = event.target instanceof Element ? event.target.closest(".k-layout") : null
      if (layout && this.$el.contains(layout) && !this.hitLayoutSurface(event.target)) {
        event.stopPropagation()
      }
    },
    isSeparator(row) {
      return (row.attrs?.rowtype ?? row.attrs?.rowType) === "separator"
    },
    select(index) {
      this.nextIndex = index
      this.$panel.dialog.open({
        component: "k-zeimoto-layout-selector",
        props: { layouts: this.layouts, selector: this.selector, value: null },
        on: {
          submit: (choice) => {
            if (choice?.[0] === "separator") this.addSeparator()
            else if (Array.isArray(choice)) this.onAdd(choice)
            this.$panel.dialog.close()
          },
        },
      })
    },
    addSeparator() {
      this.rows.splice(this.nextIndex, 0, {
        attrs: { rowtype: "separator", separatorsize: "base" },
        columns: [],
        id: this.$helper.uuid(),
      })
      this.save()
    },
    duplicateContent(index, row) {
      const copy = row.attrs?.anchor ? { ...row, attrs: { ...row.attrs, anchor: "" } } : row
      this.duplicate(index, copy)
    },
    updateAttrs(index, attrs) {
      this.rows[index].attrs = this.isSeparator(this.rows[index])
        ? {
            rowtype: "separator",
            separatorsize:
              attrs.separatorsize ??
              attrs.separatorSize ??
              this.rows[index].attrs.separatorsize ??
              this.rows[index].attrs.separatorSize ??
              "base",
          }
        : attrs
      this.save()
    },
  },
  template: `
    <div :class="$attrs.class" :style="$attrs.style" @click.capture="guardLayoutClick">
      <k-draggable v-if="hasFieldsets && rows.length" v-bind="draggableOptions" class="k-layouts" @sort="save">
        <template v-for="(row, index) in rows" :key="row.id">
          <k-zeimoto-separator v-if="isSeparator(row)" v-bind="row"
            :disabled="disabled" :endpoints="endpoints" :is-selected="selected === row.id" :settings="separatorSettings"
            @append="select(index + 1)" @duplicate="duplicate(index, row)" @prepend="select(index)"
            @remove="remove(row)" @select="selected = row.id" @update-attrs="updateAttrs(index, $event)" />
          <k-layout v-else v-bind="row"
            :disabled="disabled" :endpoints="endpoints" :fieldset-groups="fieldsetGroups" :fieldsets="fieldsets"
            :is-selected="selected === row.id" :layouts="layouts" :settings="contentSettings"
            @append="select(index + 1)" @change="change(index, row)" @copy="copy($event, index)"
            @duplicate="duplicateContent(index, row)" @paste="pasteboard(index + 1)" @prepend="select(index)"
            @remove="remove(row)" @select="selected = row.id" @update-attrs="updateAttrs(index, $event)"
            @update-column="updateColumn({ layout: row, index, ...$event })" />
        </template>
      </k-draggable>
      <k-empty v-else-if="!hasFieldsets" class="k-layout-empty" icon="dashboard">
        {{ $t('field.blocks.fieldsets.empty') }}
      </k-empty>
      <k-empty v-else class="k-layout-empty" icon="dashboard" @click="disabled ? undefined : select(0)">
        {{ empty ?? $t('field.layout.empty') }}
      </k-empty>
      <k-box v-for="anchor in duplicateAnchors" :key="anchor" class="zeimoto-layout-duplicate-anchor" icon="alert"
        theme="negative" :text="$t('error.zeimoto-layout.validation.anchor', { anchor })" />
      <k-box v-for="anchor in reservedAnchorsInUse" :key="'reserved-' + anchor" class="zeimoto-layout-reserved-anchor"
        icon="alert" theme="negative" :text="$t('error.zeimoto-layout.validation.reserved-anchor', { anchor })" />
    </div>
  `,
}

const Field = {
  extends: "k-layout-field",
  props: fieldProps,
  template: `
    <k-field v-bind="$props" :class="['k-layout-field', $attrs.class]" :style="$attrs.style" :input="false">
      <k-validator :count="value.length" :max="max" :min="min" :required="required">
        <k-zeimoto-layout ref="layouts" v-bind="$props" @input="$emit('input', $event)" />
      </k-validator>
      <footer v-if="!disabled && hasFieldsets">
        <k-button icon="add" size="xs" variant="filled" :title="$t('add')" @click="$refs.layouts.select(value.length)" />
      </footer>
      <template v-if="!disabled && hasFieldsets" #options>
        <k-button-group layout="collapsed">
          <k-button :autofocus="autofocus" class="input-focus" icon="add" size="xs" variant="filled"
            :text="$t('add')" @click="$refs.layouts.select(0)" />
          <k-button icon="dots" size="xs" variant="filled" @click="$refs.options.toggle()" />
          <k-dropdown ref="options" :options="options" align-x="end" />
        </k-button-group>
      </template>
    </k-field>
  `,
}

panel.plugin("zeimoto/layout", {
  components: {
    "k-zeimoto-layout-selector": LayoutSelector,
    "k-zeimoto-layout": Layouts,
    "k-zeimoto-separator": Separator,
  },
  fields: {
    "zeimoto-layout": Field,
  },
})
