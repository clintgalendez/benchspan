<script setup lang="ts">
defineProps<{ code: string }>()
</script>
<template>
  <svg
    class="machine-art"
    viewBox="0 0 200 145"
    fill="none"
    stroke="#152f53"
    stroke-width="2.1"
    stroke-linejoin="round"
    stroke-linecap="round"
    aria-hidden="true"
  >
    <ellipse cx="99" cy="123" rx="72" ry="9" fill="#aac5e0" opacity=".42" stroke="none" />
    <g v-if="code === 'PR-02'">
      <path d="M51 116V23L133 16L154 25V113L127 128Z" fill="#f7fbff" />
      <path d="M133 16L154 25V113L127 128V32Z" fill="#8daed2" />
      <path d="M51 23L127 32V128L51 116Z" fill="#d6e6f8" />
      <path d="M59 32L120 39V108L59 99Z" fill="#29486a" />
      <path d="M64 94L81 86L116 90V101Z" fill="#98bfd7" />
      <path d="M77 91V76L88 71L103 74V90L93 95Z" fill="#ff9840" />
      <path d="M77 76L93 79L103 74M93 79V95M60 52L119 59" />
      <path d="M79 48L98 51V64L89 69L79 62Z" fill="#bcd5f1" />
      <path d="M88 69V72M138 41V99M145 38V96" stroke="#112d50" />
      <path d="M108 114L119 116V122L108 120Z" fill="#4285ff" />
      <path d="M61 106L78 109M61 110L78 113" />
    </g>
    <g v-else-if="code === 'DP-04'">
      <path d="M53 107L102 93L147 104V112L101 128L53 115Z" fill="#92acd1" />
      <path d="M53 107L101 119L147 104M101 119V128" />
      <path d="M111 103V37H123V103Q117 110 111 103Z" fill="#dceafa" />
      <path d="M62 76L101 68L125 75V81L85 91L62 83Z" fill="#ff9840" />
      <path d="M62 76L85 83L125 75M85 83V91" />
      <path d="M69 38V53L76 61L85 54V37Z" fill="#8baacd" />
      <path d="M76 61V70M99 41L127 58M99 41L95 67M99 41L132 32" />
      <path d="M55 25L108 12L137 19V37L82 50L55 42Z" fill="#dceafa" />
      <path d="M55 25L82 32L137 19M82 32V50" />
      <path d="M65 32L72 34V41L65 39Z" fill="#ff9840" />
      <circle cx="128" cy="59" r="5" fill="#244366" />
    </g>
    <g v-else>
      <path d="M25 74L73 52L175 68V94L127 121L25 102Z" fill="#f7fbff" />
      <path d="M25 74L127 91L175 68V94L127 121V91" fill="#98b7db" />
      <path d="M33 84L98 95V104L33 93Z" fill="#274463" />
      <path d="M105 96L119 98V106L105 104Z" fill="#ff9840" />
      <path d="M136 96L165 81M136 103L165 88" />
      <g v-if="code === 'LC-01'">
        <path d="M25 74L42 46L77 31L175 47V68L127 91Z" fill="#c3d7ef" />
        <path d="M42 46L141 62L175 47M141 62L127 91" />
        <path d="M52 54L128 66L119 82L43 69Z" fill="#ff9840" />
      </g>
      <g v-else-if="code === 'CN-03'">
        <path d="M36 72L72 57L162 69L127 85Z" fill="#ffbc70" />
        <path d="M56 73L86 60M75 76L105 63M94 79L124 66M113 82L143 69" />
        <path d="M52 69V32L70 24L156 38V70L144 75V48L65 36V72Z" fill="#dceafa" />
        <path d="M52 32L144 48L156 38M52 69L65 72" />
        <path d="M90 32L110 35V58L101 64L90 59Z" fill="#5786c0" />
        <path d="M101 64V71" />
      </g>
      <g v-else>
        <path d="M30 74V48L70 32L173 47V69L127 90Z" fill="#c3d7ef" />
        <path d="M30 48L127 63L173 47M127 63V90" />
        <path d="M42 56L116 68V80L42 68Z" fill="#224268" />
        <path d="M107 77Q90 99 107 117L58 108Q45 90 55 69Z" fill="#ffab59" />
      </g>
    </g>
  </svg>
</template>
