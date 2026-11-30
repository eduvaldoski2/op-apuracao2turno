//+------------------------------------------------------------------+
//| PainelCotacoes.mq5                                               |
//| Envia cotacoes do MetaTrader 5 para o painel pessoal.            |
//| SOMENTE LEITURA: este programa nao tem nenhuma funcao de ordem.  |
//| Deixe "Algo Trading" desligado no MetaTrader.                    |
//+------------------------------------------------------------------+
#property copyright "Minhas acoes"
#property version   "1.00"

input string Codigo    = "";   // Codigo gerado no painel (Ajustes)
input string Endereco  = "https://oficinapolitica.com.br/investimentos/mt5.php";
input int    Intervalo = 10;   // Segundos entre os envios

string g_pedir[];

int OnInit()
  {
   if(StringLen(Codigo) < 20)
     {
      Alert("Cole o codigo gerado no painel (Ajustes).");
      return(INIT_PARAMETERS_INCORRECT);
     }
   EventSetTimer((int)MathMax(Intervalo, 5));
   Comment("PainelCotacoes: ligando...");
   return(INIT_SUCCEEDED);
  }

void OnDeinit(const int reason)
  {
   EventKillTimer();
   Comment("");
  }

void OnTimer()
  {
   Envia();
  }

void Envia()
  {
   if(!TerminalInfoInteger(TERMINAL_CONNECTED))
     {
      Comment("PainelCotacoes: sem conexao com a corretora.");
      return;
     }
   datetime agora = TimeTradeServer();
   string corpo = "{\"q\":[";
   int n = 0;
   for(int i = 0; i < ArraySize(g_pedir); i++)
     {
      string s = g_pedir[i];
      if(!SymbolSelect(s, true))
         continue;
      MqlTick t;
      if(!SymbolInfoTick(s, t) || t.last <= 0 || t.time == 0)
         continue;
      long idade = (long)(agora - t.time);
      if(idade < 0)
         idade = 0;
      if(n > 0)
         corpo += ",";
      corpo += "{\"t\":\"" + s + "\",\"p\":" + DoubleToString(t.last, 4) + ",\"i\":" + IntegerToString(idade) + "}";
      n++;
     }
   corpo += "]}";

   char dados[];
   char resposta[];
   string cabecalhoResposta;
   int tamanho = StringToCharArray(corpo, dados, 0, WHOLE_ARRAY, CP_UTF8) - 1;
   ArrayResize(dados, tamanho);
   string cabecalho = "Content-Type: application/json\r\nX-Codigo: " + Codigo + "\r\n";
   ResetLastError();
   int status = WebRequest("POST", Endereco, cabecalho, 5000, dados, resposta, cabecalhoResposta);
   if(status == -1)
     {
      Comment("PainelCotacoes: nao enviou (erro " + IntegerToString(GetLastError()) +
              ").\nLibere o endereco em Ferramentas > Opcoes > Expert Advisors.");
      return;
     }
   if(status != 200)
     {
      Comment("PainelCotacoes: o painel recusou (resposta " + IntegerToString(status) + "). Confira o codigo.");
      return;
     }
   LePedidos(CharArrayToString(resposta, 0, WHOLE_ARRAY, CP_UTF8));
   Comment("PainelCotacoes: " + IntegerToString(n) + " acoes enviadas as " +
           TimeToString(TimeLocal(), TIME_SECONDS) + ". Acompanhando " +
           IntegerToString(ArraySize(g_pedir)) + ".");
  }

// le a lista "pedir":["XXXX3","YYYY4"] da resposta do painel
void LePedidos(string r)
  {
   int ini = StringFind(r, "\"pedir\":[");
   if(ini < 0)
      return;
   ini += 9;
   int fim = StringFind(r, "]", ini);
   if(fim < 0)
      return;
   string lista = StringSubstr(r, ini, fim - ini);
   StringReplace(lista, "\"", "");
   if(StringLen(lista) == 0)
     {
      ArrayResize(g_pedir, 0);
      return;
     }
   StringSplit(lista, ',', g_pedir);
  }
//+------------------------------------------------------------------+
