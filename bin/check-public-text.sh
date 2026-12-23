#!/usr/bin/env bash
# Looks for internal notes and secrets in a public repository. Needs only bash, grep, find and (for --commits) git.
# Copy this file as it is to the other public repositories.
#
# Usage:  check-public-text.sh [directory]            scan the files under a directory (default: repository root)
#         check-public-text.sh --commits <git-range>  scan the messages of the commits in a range, e.g. origin/main..HEAD
#
# BLOCKS (exit 1): live API keys, JWTs, private keys, e-mail addresses, UUIDs, home directories, tunnel and hosting
# domains, internal documentation paths, ticket numbers, decisions of the owner, open weaknesses in docs and fixtures,
# escaped \uXXXX text in JSON (it cannot be scanned), and the names in PUBLIC_TEXT_FORBIDDEN.
# WARNS (exit 0): code paths of other repositories, task numbers, "fail-open"-like words inside code.
#
# PUBLIC_TEXT_FORBIDDEN: regular expression (alternatives separated by |) with names of stores and people.
# PUBLIC_TEXT_FORBIDDEN_FILE: path of a list outside the repositories, one regular expression per line (blank lines
# and lines starting with # ignored). Neither is written in the repository. Both unset: the names are NOT checked and
# the script says so. An invalid expression FAILS the run. A forbidden name is reported by file and line only, never
# by the text that matched.
#
# Exceptions: the file .public-text-allow (or $PUBLIC_TEXT_ALLOW), one per line, three fields separated by " :: ":
#   <path, or * for any file> :: <text that must appear in the line> :: <reason, required>
# A line without a reason is an error. Lines starting with # are comments.
set -uo pipefail

mode=files; range=''; root=''
while [ $# -gt 0 ]; do
  case "$1" in
    --commits) mode=commits; range="${2:-}"; shift 2 || { echo "check-public-text: --commits needs a range" >&2; exit 2; } ;;
    *) root="$1"; shift ;;
  esac
done
root="${root:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
cd "$root" || exit 2
allow_file="${PUBLIC_TEXT_ALLOW:-.public-text-allow}"

# ---- adjustable lists (extended regular expressions, case-insensitive) ----
secrets='sk_live_[A-Za-z0-9]|whsec_[A-Za-z0-9]{8,}|ghp_[A-Za-z0-9]{10,}|\bAKIA[0-9A-Z]{16}\b|eyJ[A-Za-z0-9_-]{8,}\.eyJ[A-Za-z0-9_-]{8,}\.|-----BEGIN [A-Z ]*PRIVATE KEY-----'
emails='[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}'
# built-in examples: they are cut out of the line, and what is left of it is checked again
email_examples='git@github\.com|[A-Za-z0-9._%+-]+@(example\.(com|org|net)|[a-z.]*\.test|localhost)\b'
uuids='\b[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\b'
uuid_examples='00000000-0000-[0-9a-f]{4}-[0-9a-f]{4}-0{12}|11111111-1111-1111-1111-111111111111|ffffffff-ffff-ffff-ffff-ffffffffffff|123e4567-e89b-12d3-a456-426614174000'
homes='/home/[a-z_][a-z0-9_-]*/|(^|[^[:alnum:]_.-])/root/|/Users/[A-Za-z_][A-Za-z0-9_-]*/'
hosting='railway\.app|ts\.net|ngrok|trycloudflare\.com|loca\.lt|serveo\.net|localtunnel|\.tunnelmole\.'
internal_docs='(^|[^[:alnum:]_])wiki/|docs/(internal|CLAUDE|architecture|INDEX|superpowers)/|(^|[^[:alnum:]_/.-])specs/|\.memory/|\.claude/'
tickets='\bSEC-[0-9]+\b'
sessions='claude\.ai/(code|chat|share)/'
# searched on the text with every run of spaces and line breaks squeezed to one space
decisions='decisi.{1,2}n del usuario|decisi.{1,2}n del propietario|user decision|decided by the owner|aprobad[ao] por el usuario|decidid[ao] por el usuario|el usuario decidi.{1,2}|decisi.{1,2}n de la propietaria|decidid[ao] por la propietaria|la propietaria decidi.{1,2}'
weaknesses='fail-open|fail[[:space:]]+open|se[[:space:]]+salta|sin[[:space:]]+verificar|not[[:space:]]+yet[[:space:]]+verified|known[[:space:]]+weakness|debilidad[[:space:]]+abierta|no[[:space:]]+est.{1,2}[[:space:]]+verificad'
warn_paths='packages/|apps/api|apps/dashboard'
warn_tasks='[Tt]ask #?[0-9]+|\bTASK-[0-9]+'
escaped_unicode='(^|[^\\])\\u[0-9a-fA-F]{4}'   # a doubled backslash is not an escape
# only third-party code and git internals are skipped (binary files are skipped by grep itself)
skip_paths='(^|/)(vendor|node_modules|\.git)/'

fail=0
say() { printf '%s\n' "$1"; }

# ---- exceptions ----
allow_paths=(); allow_texts=()
if [ -f "$allow_file" ]; then
  n=0
  while IFS= read -r l || [ -n "$l" ]; do
    n=$((n+1)); case "$l" in ''|'#'*) continue ;; esac
    p="${l%% :: *}"; rest="${l#* :: }"; t="${rest%% :: *}"; why="${rest#* :: }"
    if [ "$rest" = "$l" ] || [ "$why" = "$rest" ] || [ -z "${why// /}" ] || [ -z "$t" ]; then
      echo "check-public-text: $allow_file line $n needs 'path :: text :: reason'" >&2; exit 1
    fi
    allow_paths+=("$p"); allow_texts+=("$t")
  done < "$allow_file"
fi
# remove from a line ONLY the texts an exception allows for that file; what is left is examined again
strip_allowed() { # file text
  local i t="$2"
  for i in "${!allow_paths[@]}"; do
    if [ "${allow_paths[$i]}" = '*' ] || [ "./${allow_paths[$i]#./}" = "$1" ]; then t="${t//"${allow_texts[$i]}"/}"; fi
  done
  printf '%s' "$t"
}

# print the hits ("file:line:text") that are still there after the exceptions
report() { # label flag(block|warn) regex [built-in-examples-regex]  (hits on stdin)
  local found=0 hit f rest left sep=$'\001'
  while IFS= read -r hit; do
    f="${hit%%:*}"; rest="${hit#*:}"
    left=$(strip_allowed "$f" "$rest")
    [ -n "${4:-}" ] && left=$(printf '%s' "$left" | sed -E "s${sep}$4${sep}${sep}Ig")
    printf '%s' "$left" | grep -qEi -- "$3" || continue
    if [ "$1" = 'forbidden name' ]; then say "[$2] $1: $(printf '%s' "$hit" | cut -d: -f1,2) (text not shown)"
    else say "[$2] $1: $(printf '%s' "$hit" | cut -c1-200)"; found=1; continue; fi
    found=1
  done
  [ "$found" = 1 ] && [ "$2" = block ] && fail=1
  return 0
}

if [ "$mode" = commits ]; then
  [ -n "$range" ] || { echo "check-public-text: --commits needs a range" >&2; exit 2; }
  git rev-parse --git-dir >/dev/null 2>&1 || { echo "check-public-text: not a git repository" >&2; exit 2; }
  msgs=$(git log --format='%H%n%B%n----' "$range" 2>&1) || { echo "check-public-text: bad range '$range'" >&2; exit 2; }
  tmp=$(mktemp); printf '%s\n' "$msgs" | cat > "$tmp"
  files="$tmp"
else
  # in a git checkout: the tracked files (what gets published); otherwise every file under the directory
  if [ "$(git rev-parse --show-toplevel 2>/dev/null)" = "$(pwd -P)" ]; then
    list=$(git ls-files | sed 's|^|./|')
  else
    list=$(find . -type f -not -path './.git/*')
  fi
  files=$(printf '%s\n' "$list" | grep -vE "$skip_paths" | grep -v -- "$allow_file$" | sort)
fi

scan() { # label regex flag [file-list] [exclude-regex]
  local list="${4-$files}" ex="${5:-}" out rc
  [ -n "$list" ] || return 0
  if [ "$mode" = commits ]; then out=$(grep -nEIi -- "$2" "$list" 2>&1); rc=$?
  else out=$(printf '%s\n' "$list" | xargs -d '\n' grep -HnEIi -- "$2" 2>&1); rc=$?; fi
  if [ "$rc" -gt 1 ] && [ "$rc" -ne 123 ]; then echo "check-public-text: grep failed ($rc) for '$1': $out" >&2; fail=1; return; fi
  [ -n "$out" ] || return 0
  [ "$mode" = commits ] && out=$(printf '%s\n' "$out" | sed 's/^\([0-9]*\):/commit-messages:\1:/')
  report "$1" "$3" "$2" "$ex" <<< "$out"  # not a pipe: report sets $fail
}

# like scan, but over the whole text of each file with spaces and line breaks squeezed, so a phrase split over two
# lines or typed with double spaces is still found; prints "file:0:match"
# comment markers at the start of a line (// # * /* <!-- --) are dropped first, so a phrase split over two comment
# lines is still one phrase
flat() { sed -E 's@^[[:space:]]*(//+|#+|\*+|/\*+|<!--|--)[[:space:]]?@@' "$1" | tr '\n' ' ' | tr -s '[:space:]' ' '; }
scan_flat() { # label regex flag
  local f out
  if [ "$mode" = commits ]; then out=$(flat "$files" | grep -oEi -- "$2" | sed 's/^/commit-messages:0:/')
  else
    out=$(printf '%s\n' "$files" | while IFS= read -r f; do
      [ -n "$f" ] && flat "$f" | grep -aoEi -- "$2" | sed "s|^|$f:0:|"
    done)
  fi
  [ -n "$out" ] || return 0
  report "$1" "$3" "$2" <<< "$out"
}

# forbidden names: the variable and the list file, joined; an invalid expression must fail, not pass in silence
forbidden="${PUBLIC_TEXT_FORBIDDEN:-}"
if [ -n "${PUBLIC_TEXT_FORBIDDEN_FILE:-}" ]; then
  [ -r "$PUBLIC_TEXT_FORBIDDEN_FILE" ] || { echo "check-public-text: PUBLIC_TEXT_FORBIDDEN_FILE cannot be read" >&2; exit 1; }
  fromfile=$(grep -vE '^[[:space:]]*(#|$)' "$PUBLIC_TEXT_FORBIDDEN_FILE" | paste -sd'|' -)
  forbidden="${forbidden:+$forbidden|}$fromfile"
fi
if [ -n "$forbidden" ]; then
  printf '' | grep -E -- "$forbidden" >/dev/null 2>&1; [ $? -le 1 ] || { echo "check-public-text: the forbidden names are not a valid regular expression" >&2; exit 1; }
fi

if [ "$mode" = commits ]; then text_files="$files"; code_files=''
else
  code_files=$(printf '%s\n' "$files" | grep -E '\.(php|js|phtml|sh|xml|html)$' || true)
  text_files=$(printf '%s\n' "$files" | grep -vE '\.(php|js|phtml|sh|xml|html)$' || true)
fi
json_files=$(printf '%s\n' "$files" | grep -E '\.json$' || true)

scan 'secret' "$secrets" block
scan 'e-mail address' "$emails" block "$files" "$email_examples"
scan 'UUID' "$uuids" block "$files" "$uuid_examples"
scan 'home directory' "$homes" block
scan 'hosting or tunnel domain' "$hosting" block
scan 'internal documentation path' "$internal_docs" block
scan 'ticket number' "$tickets" block
scan 'claude.ai session link' "$sessions" block
scan_flat 'decision of the owner' "$decisions" block
scan 'open weakness' "$weaknesses" block "$text_files"
scan 'open weakness in code' "$weaknesses" warn "$code_files"
scan 'escaped unicode in JSON (cannot be scanned)' "$escaped_unicode" block "$json_files"
scan 'code path of another repository' "$warn_paths" warn
scan 'task number' "$warn_tasks" warn

# file names are text too
if [ "$mode" = files ]; then
  names="$internal_docs|$hosting|$tickets|$sessions"
  out=$(printf '%s\n' "$list" | grep -nEi -- "$names" | sed 's/^[0-9]*:/file-name:0:/')
  [ -n "$out" ] && report 'file name' block "$names" <<< "$out"
  if [ -n "$forbidden" ]; then
    out=$(printf '%s\n' "$list" | grep -nEi -- "$forbidden" | sed 's/^\([0-9]*\):/file-name:\1:/')
    [ -n "$out" ] && report 'forbidden name' block "$forbidden" <<< "$out"
  fi
fi

if [ -n "$forbidden" ]; then
  scan 'forbidden name' "$forbidden" block
  scan_flat 'forbidden name' "$forbidden" block   # a name with a space typed with two, or split over two lines
else
  say "[warn] PUBLIC_TEXT_FORBIDDEN is not set: store and person names were NOT checked"
fi
[ "$mode" = commits ] && rm -f "$tmp"

if [ "$fail" -ne 0 ]; then echo "check-public-text: FAILED (see docs/test-fixtures.md)" >&2; exit 1; fi
say "check-public-text: no blocking findings"
