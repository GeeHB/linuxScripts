# .bashrc

if [ -f ~/.bash_aliases ]; then
    . ~/.bash_aliases
fi

# Source global definitions
if [ -f /etc/bashrc ]; then
	. /etc/bashrc
fi

# User specific environment
if ! [[ "$PATH" =~ "$HOME/.local/bin:$HOME/bin:" ]]
then
    PATH="$HOME/.local/bin:$HOME/bin:/etc/scripts:$PATH"
fi
export PATH

# Uncomment the following line if you don't like systemctl's auto-paging feature:
# export SYSTEMD_PAGER=

export EDITOR="vim"

#
# Prompt
# 

# Ce kernel a un prompt "rouge"
PROTECTED_KERNEL="5.14.11"

# strpos
#   Recherche d'une sous chaine dans une chaine
#
#   $1 : Chaine
#   $2 : sous chaine recherchée
#
#   ret : index ou -1
strpos(){
  x="${1%%$2*}"
  [[ "$x" = "$1" ]] && echo -1 || echo "${#x}"
}

# Kernel protégé ?
k=$(uname -r)

pos=$(strpos "$k" "$PROTECTED_KERNEL")
if [ $pos = 0 ]; then
    # Oui !!!
    #export PS1="\[$(tput bold)\][$(tput setaf 1)\]\u@\h\[$(tput setaf 4)\] \W\[$(tput sgr0)\]]\\$ "
    export PS1="\[\e[38;5;196m\]\u\[\e[38;5;202m\]@\[\e[38;5;208m\]\h \[\e[38;5;220m\]\w \[\033[0m\]$ "
else
    #export PS1="[\[$(tput setaf 2)\]\u\[$(tput sgr0)\]@\h\[$(tput bold)\]\[$(tput setaf 4)\] \W\[$(tput sgr0)\]]\\$ "
    export PS1="\[\e[38;5;34m\]\u\[\e[38;5;40m\]@\[\e[38;5;46m\]\h \[\e[38;5;154m\]\w \[\033[0m\]$ "
fi

export PATH="/etc/scripts:$PATH"
