# Quelques alias (et fonctions liées aux alias) ...

*le 8 août 2024 par JHB*

### Appels

Pour lister les alias : 

```
alias -p
```

  
Pour créer un alias : 

```
alias {alias}={commande}
```

Par exemple : 

```
alias ll="ls -l"
```

Pour que ces alias soient persistants, il faut les ajouter dans les fichier `~/.bashrc`. 

On peut aussi, dans ce fichier effectuer un appel vers un fichier contenant tous les alias du compte.

Par exemple, au début de `~/.bashrc`  : 

```
# Import des alias
if [ -f ~/.bash_aliases ]; then
    . ~/.bash_aliases
fi
```

Avec le fichier d'alias correspondant : 

```
# List of aliases
alias dgeany="/etc/scripts/dgeany.sh"
alias etrash="/etc/scripts/dCleaner/dCleaner.py -np -c %trash% -d1 -r"
alias tc="sudo /etc/scripts/timecapsule.sh"
```