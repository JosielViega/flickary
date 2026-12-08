<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\StatisticsController;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Navigation\PartialNavigationRequest;
use App\Statistics\MonthlyStatistic;
use App\Statistics\PersonalStatistics;
use App\Statistics\StatisticsReader;
use PHPUnit\Framework\TestCase;

final class StatisticsControllerTest extends TestCase
{
    protected function setUp():void{$_SESSION=[];}

    public function testVisitorRedirectsWithoutReadingStatistics():void
    {
        [$controller,$reader]=$this->fixture(false);self::assertSame(303,$controller->index()->status());self::assertSame(0,$reader->calls);
    }

    public function testAuthenticatedPageRendersCinematicSummaryAndAccessibleProportionalMonths():void
    {
        [$controller,$reader]=$this->fixture(true);$response=$controller->index();$body=$response->body();
        self::assertSame(200,$response->status());self::assertSame(1,$reader->calls);
        self::assertStringContainsString('Seu tempo com histórias',$body);
        self::assertStringContainsString('2 h 16 min*',$body);
        self::assertStringContainsString('1 visualização sem duração conhecida',$body);
        self::assertSame(12,substr_count($body,'statistics-chart__month'));
        self::assertStringContainsString('--bar-height:100%',$body);
        self::assertStringContainsString('--bar-height:0%',$body);
        self::assertSame(1,substr_count($body,'statistics-chart__month is-peak'));
        self::assertStringContainsString('Episódios marcados como assistidos',$body);
        self::assertStringContainsString('/minha-lista?status=planned',$body);
        self::assertStringNotContainsString('TMDB_READ_ACCESS_TOKEN',$body);
        self::assertSame(5,preg_match_all('/<(?:a|span) class="bottom-nav__item/',$body));
    }

    public function testEmptyJourneyUsesOneHumanStateAndOmitsZeroDashboard():void
    {
        [$controller,$reader]=$this->fixture(true);$reader->statistics=$this->statistics(empty:true);$body=$controller->index()->body();
        self::assertStringContainsString('Sua história começa aqui.',$body);
        self::assertStringContainsString('href="/buscar"',$body);
        self::assertStringNotContainsString('statistics-primary-metrics',$body);
        self::assertStringNotContainsString('statistics-chart__month',$body);
        self::assertStringContainsString('Nenhum tempo registrado',$body);
    }

    public function testAllUnknownDurationsDifferFromNoHistoryAndDoNotInventTime():void
    {
        [$controller,$reader]=$this->fixture(true);$reader->statistics=$this->statistics(knownMinutes:0,unknown:3,totalViews:3);$body=$controller->index()->body();
        self::assertStringContainsString('Tempo ainda não disponível',$body);
        self::assertStringContainsString('3 visualizações sem duração conhecida',$body);
        self::assertStringNotContainsString('0 min',$body);
    }

    public function testTiedPeakIsDeterministicAndZeroSeriesHasNoPeak():void
    {
        [$controller,$reader]=$this->fixture(true);$reader->statistics=$this->statistics(monthCounts:[2,2,0,0,0,0,0,0,0,0,0,0]);$body=$controller->index()->body();
        self::assertSame(1,substr_count($body,'statistics-chart__month is-peak'));
        self::assertStringContainsString('m1: 2 visualizações, maior atividade do período',$body);
        $reader->statistics=$this->statistics(monthCounts:array_fill(0,12,0));$zeroBody=$controller->index()->body();
        self::assertStringNotContainsString('statistics-chart__month is-peak',$zeroBody);
    }

    public function testStatisticsFragmentIsNeverCacheable():void
    {
        [$controller]=$this->fixture(true,true);self::assertStringContainsString('data-cacheable="0"',$controller->index()->body());
    }

    /** @param null|list<int> $monthCounts */
    private function statistics(bool$empty=false,int$knownMinutes=136,int$unknown=1,int$totalViews=3,?array$monthCounts=null):PersonalStatistics
    {
        $counts=$monthCounts??array_merge(array_fill(0,11,0),[3]);$months=[];
        foreach($counts as$i=>$count){$months[]=new MonthlyStatistic('2026-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT),'m'.($i+1),$count);}
        if($empty)return new PersonalStatistics(0,0,0,0,0,0,0,0,0,0,0,$months,['planned'=>0,'watching'=>0,'paused'=>0,'completed'=>0,'dropped'=>0],0,0,0,0,0,0);
        return new PersonalStatistics($totalViews,2,1,1,1,2,1,$knownMinutes,$unknown,3,3,$months,['planned'=>1,'watching'=>0,'paused'=>0,'completed'=>0,'dropped'=>0],1,2,3,1,1,1,1,1,1,1,2,1,8.5);
    }

    private function fixture(bool$authenticated,bool$partial=false):array
    {
        $session=new Session(false);$auth=new Auth($session);if($authenticated)$auth->login(7);$csrf=new Csrf($session);$reader=new StatisticsMemoryReader($this->statistics());
        $request=new Request(server:$partial?['REQUEST_METHOD'=>'GET','HTTP_X_FLICKARY_NAVIGATION'=>'partial']:[]);$view=new View(dirname(__DIR__).'/resources/views',partialNavigation:new PartialNavigationRequest($request));
        return[new StatisticsController($view,$auth,$csrf,$reader),$reader];
    }
}

final class StatisticsMemoryReader implements StatisticsReader
{
    public int$calls=0;
    public function __construct(public PersonalStatistics$statistics){}
    public function readForUser(int$userId,string$today):PersonalStatistics{$this->calls++;return$this->statistics;}
}
